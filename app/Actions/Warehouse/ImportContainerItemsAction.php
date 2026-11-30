<?php

namespace App\Actions\Warehouse;

use App\Imports\ContainerItemsImport;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ImportContainerItemsAction
{
    /**
     * @var array<string, array<int, string>>
     */
    private array $aliases = [
        'sku_code' => ['sku_code', 'sku', 'kode_sku', 'kode', 'kode_barang'],
        'item_name' => ['item_name', 'nama_barang', 'nama', 'nama_item'],
        'category' => ['category', 'kategori'],
        'quantity_initial' => ['quantity_initial', 'jumlah', 'qty', 'quantity', 'jumlah_awal', 'stok'],
        'unit' => ['unit', 'satuan'],
        'rack_location' => ['rack_location', 'rak', 'lokasi_rak', 'lokasi'],
        'condition_note' => ['condition_note', 'catatan', 'kondisi', 'catatan_kondisi'],
    ];

    /**
     * @return array{imported:int, updated:int, skipped:int, errors:array<int, string>}
     */
    public function handle(Container $container, UploadedFile $file, User $user): array
    {
        $sheets = Excel::toArray(new ContainerItemsImport, $file);
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'file' => 'File import kosong atau tidak memiliki baris data.',
            ]);
        }

        $header = array_shift($rows);
        $columns = $this->mapColumns($header);

        if (! isset($columns['sku_code'], $columns['item_name'], $columns['quantity_initial'])) {
            throw ValidationException::withMessages([
                'file' => 'Header wajib memuat kolom SKU, Nama Barang, dan Jumlah.',
            ]);
        }

        $summary = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];

        DB::transaction(function () use ($container, $rows, $columns, $user, $file, &$summary): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $sku = $this->value($row, $columns, 'sku_code');
                $name = $this->value($row, $columns, 'item_name');
                $quantityRaw = $this->value($row, $columns, 'quantity_initial');
                $quantity = $this->parseQuantity($quantityRaw);

                if ($sku === '' || $name === '' || $quantity < 1) {
                    $summary['skipped']++;
                    $summary['errors'][] = "Baris {$line}: SKU, nama barang, dan jumlah minimal 1 wajib valid.";

                    continue;
                }

                $payload = [
                    'item_name' => $name,
                    'category' => $this->value($row, $columns, 'category') ?: null,
                    'unit' => $this->value($row, $columns, 'unit') ?: 'pcs',
                    'rack_location' => $this->value($row, $columns, 'rack_location') ?: null,
                    'condition_note' => $this->value($row, $columns, 'condition_note') ?: null,
                ];

                $existing = ContainerItem::withTrashed()
                    ->where('container_id', $container->id)
                    ->where('sku_code', $sku)
                    ->lockForUpdate()
                    ->first();

                if ($existing?->trashed()) {
                    $summary['skipped']++;
                    $summary['errors'][] = "Baris {$line}: SKU {$sku} pernah dihapus. Pulihkan data lama atau gunakan SKU lain.";

                    continue;
                }

                if ($existing) {
                    $before = $existing->quantity_current;
                    $after = $before + $quantity;

                    $existing->update([
                        ...$payload,
                        'quantity_initial' => $existing->quantity_initial + $quantity,
                        'quantity_current' => $after,
                    ]);

                    StockMutation::create([
                        'container_item_id' => $existing->id,
                        'type' => 'IN',
                        'quantity' => $quantity,
                        'before_stock' => $before,
                        'after_stock' => $after,
                        'rack_location_to' => $payload['rack_location'] ?? $existing->rack_location,
                        'purpose' => 'Import Excel kontainer',
                        'handled_by' => $user->id,
                    ]);

                    $summary['updated']++;

                    continue;
                }

                $item = ContainerItem::create([
                    'container_id' => $container->id,
                    'sku_code' => $sku,
                    'quantity_initial' => $quantity,
                    'quantity_current' => $quantity,
                    ...$payload,
                ]);

                StockMutation::create([
                    'container_item_id' => $item->id,
                    'type' => 'IN',
                    'quantity' => $quantity,
                    'before_stock' => 0,
                    'after_stock' => $quantity,
                    'rack_location_to' => $item->rack_location,
                    'purpose' => 'Import Excel kontainer',
                    'handled_by' => $user->id,
                ]);

                $summary['imported']++;
            }

            app(AuditLogger::class)->record(
                'warehouse',
                'items_imported',
                "Import barang kontainer {$container->container_number}: {$summary['imported']} baru, {$summary['updated']} diperbarui",
                $container,
                [
                    'imported' => $summary['imported'],
                    'updated' => $summary['updated'],
                    'skipped' => $summary['skipped'],
                    'file_name' => $file->getClientOriginalName(),
                ],
                $user,
            );
        });

        return $summary;
    }

    /**
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapColumns(array $header): array
    {
        $normalized = [];

        foreach ($header as $index => $label) {
            $normalized[$this->normalize((string) $label)] = $index;
        }

        $columns = [];

        foreach ($this->aliases as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $normalized)) {
                    $columns[$canonical] = $normalized[$alias];

                    break;
                }
            }
        }

        return $columns;
    }

    private function normalize(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;

        return Str::of($value)
            ->lower()
            ->replace(['/', '-', '.'], ' ')
            ->squish()
            ->replace(' ', '_')
            ->toString();
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $columns
     */
    private function value(array $row, array $columns, string $key): string
    {
        if (! isset($columns[$key])) {
            return '';
        }

        return trim((string) ($row[$columns[$key]] ?? ''));
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function parseQuantity(string $value): int
    {
        $normalized = preg_replace('/[^0-9,.\-]/', '', $value) ?? '';
        $normalized = str_replace(',', '.', $normalized);

        return (int) round((float) $normalized);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (filled($value)) {
                return false;
            }
        }

        return true;
    }
}
