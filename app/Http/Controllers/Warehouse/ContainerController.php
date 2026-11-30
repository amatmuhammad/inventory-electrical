<?php

namespace App\Http\Controllers\Warehouse;

use App\Actions\Warehouse\ImportContainerItemsAction;
use App\Actions\Warehouse\StoreContainerAction;
use App\Actions\Warehouse\UpdateContainerAction;
use App\Enums\ContainerStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Warehouse\StoreContainerRequest;
use App\Http\Requests\Warehouse\UpdateContainerRequest;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Services\AuditLogger;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContainerController extends Controller
{
    public function index(Request $request): View
    {
        $containers = Container::query()
            ->with('creator')
            ->withCount('items')
            ->search($request->string('q')->toString())
            ->status($request->string('status')->toString())
            ->latest('arrival_date')
            ->paginate(PerPage::resolve($request, 10))
            ->withQueryString();

        $stats = [
            'total' => Container::count(),
            'draft' => Container::where('status', ContainerStatusEnum::DRAFT)->count(),
            'verified' => Container::where('status', ContainerStatusEnum::VERIFIED)->count(),
            'completed' => Container::where('status', ContainerStatusEnum::COMPLETED)->count(),
            'items' => ContainerItem::count(),
            'stock' => (int) ContainerItem::sum('quantity_current'),
            'mutations_month' => StockMutation::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'this_month' => Container::whereMonth('arrival_date', now()->month)
                ->whereYear('arrival_date', now()->year)
                ->count(),
        ];

        return view('warehouse.containers.index', compact('containers', 'stats'));
    }

    public function create(): View
    {
        return view('warehouse.containers.create');
    }

    public function store(StoreContainerRequest $request, StoreContainerAction $action): RedirectResponse
    {
        $container = $action->handle($request->validated(), $request->user());

        return redirect()
            ->route('warehouse.containers.show', $container)
            ->with('status', "Kontainer {$container->container_number} berhasil ditambahkan.");
    }

    public function show(Request $request, Container $container): View
    {
        $container->load(['creator', 'verifier']);

        $items = $container->items()
            ->withCount('mutations')
            ->orderBy('rack_location')
            ->orderBy('sku_code')
            ->paginate(PerPage::resolve($request, 20))
            ->withQueryString();

        $mutations = StockMutation::query()
            ->with(['item', 'handler'])
            ->whereHas('item', fn ($query) => $query->where('container_id', $container->id))
            ->latest()
            ->limit(10)
            ->get();

        $rackSummary = $container->items()
            ->whereNotNull('rack_location')
            ->selectRaw('rack_location, COUNT(*) as items, SUM(quantity_current) as stock')
            ->groupBy('rack_location')
            ->orderBy('rack_location')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->rack_location => [
                    'items' => (int) $row->items,
                    'stock' => (int) $row->stock,
                ],
            ]);

        $stats = [
            'skus' => $container->items()->count(),
            'initial' => (int) $container->items()->sum('quantity_initial'),
            'current' => (int) $container->items()->sum('quantity_current'),
            'low' => (int) $container->items()
                ->whereRaw('quantity_initial > 0 AND (quantity_current / quantity_initial) <= 0.25')
                ->count(),
        ];

        return view('warehouse.containers.show', compact('container', 'items', 'mutations', 'rackSummary', 'stats'));
    }

    public function edit(Container $container): View
    {
        return view('warehouse.containers.edit', compact('container'));
    }

    public function update(UpdateContainerRequest $request, Container $container, UpdateContainerAction $action): RedirectResponse
    {
        $action->handle($container, $request->validated(), $request->user());

        return redirect()
            ->route('warehouse.containers.show', $container)
            ->with('status', 'Data kontainer berhasil diperbarui.');
    }

    public function destroy(Container $container): RedirectResponse
    {
        $number = $container->container_number;

        DB::transaction(function () use ($container): void {
            $container->items()->delete();
            $container->delete();
        });

        return redirect()
            ->route('warehouse.containers.index')
            ->with('status', "Kontainer {$number} dihapus.");
    }

    public function verify(Container $container): RedirectResponse
    {
        if ($container->status === ContainerStatusEnum::COMPLETED) {
            return back()->with('error', 'Kontainer yang sudah selesai tidak dapat diverifikasi ulang.');
        }

        $container->forceFill([
            'status' => ContainerStatusEnum::VERIFIED,
            'verified_by' => request()->user()->id,
            'verified_at' => now(),
        ])->saveQuietly();

        app(AuditLogger::class)->record(
            'warehouse',
            'container_verified',
            "Kontainer {$container->container_number} diverifikasi",
            $container,
            ['status' => ContainerStatusEnum::VERIFIED->value],
        );

        return back()->with('status', 'Kontainer berhasil diverifikasi.');
    }

    public function complete(Container $container): RedirectResponse
    {
        $container->forceFill(['status' => ContainerStatusEnum::COMPLETED])->saveQuietly();

        app(AuditLogger::class)->record(
            'warehouse',
            'container_completed',
            "Kontainer {$container->container_number} ditandai selesai",
            $container,
            ['status' => ContainerStatusEnum::COMPLETED->value],
        );

        return back()->with('status', 'Kontainer ditandai selesai.');
    }

    public function downloadManifest(Container $container): StreamedResponse
    {
        abort_unless(
            $container->manifest_doc_path && Storage::disk('local')->exists($container->manifest_doc_path),
            404,
            'Dokumen manifest tidak ditemukan.'
        );

        return Storage::disk('local')->download($container->manifest_doc_path);
    }

    public function import(Request $request, Container $container, ImportContainerItemsAction $action): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel/CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus CSV, XLS, atau XLSX.',
        ]);

        try {
            $summary = $action->handle($container, $request->file('file'), $request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withErrors(['file' => 'File tidak dapat dibaca. Pastikan format Excel/CSV valid dan tidak rusak.'])
                ->withInput();
        }

        $message = "Import selesai: {$summary['imported']} barang baru, {$summary['updated']} barang diperbarui, {$summary['skipped']} baris dilewati.";

        $redirect = redirect()
            ->route('warehouse.containers.show', $container)
            ->with('status', $message);

        if ($summary['errors'] !== []) {
            $redirect->with('import_errors', $summary['errors']);
        }

        return $redirect;
    }

    public function template(): StreamedResponse
    {
        $headers = ['SKU', 'Nama Barang', 'Kategori', 'Jumlah', 'Satuan', 'Rak', 'Catatan'];
        $sample = ['SKU-001', 'MCB 3 Phase 32A', 'Protection', 10, 'pcs', 'Rak A-02', 'Kondisi baik'];

        return response()->streamDownload(function () use ($headers, $sample): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            fputcsv($handle, $sample);
            fclose($handle);
        }, 'template-import-barang-kontainer.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
