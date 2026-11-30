<?php

namespace App\Actions\Electrical;

use App\Models\ElectricalTool;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UpdateElectricalToolAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(ElectricalTool $tool, array $data, User $user): ElectricalTool
    {
        $image = $data['image'] ?? null;
        unset($data['image']);

        $borrowed = max(0, $tool->total_stock - $tool->available_stock);
        $newTotal = (int) ($data['total_stock'] ?? $tool->total_stock);

        if ($newTotal < $borrowed) {
            throw ValidationException::withMessages([
                'total_stock' => "Total stok tidak boleh lebih kecil dari jumlah yang sedang dipinjam ({$borrowed} unit).",
            ]);
        }

        if ($newTotal !== $tool->total_stock) {
            $data['available_stock'] = $newTotal - $borrowed;
        }

        if ($image instanceof UploadedFile) {
            if ($tool->image_path) {
                Storage::disk('public')->delete($tool->image_path);
            }

            $data['image_path'] = $image->store('tools', 'public');
        }

        $before = $tool->only(['tool_code', 'tool_name', 'total_stock', 'available_stock', 'status']);

        $tool->update($data);

        app(AuditLogger::class)->record(
            'electrical',
            'tool_updated',
            "Data alat {$tool->tool_code} diperbarui",
            $tool,
            ['old' => $before, 'attributes' => $tool->only(array_keys($before))],
            $user,
        );

        return $tool->refresh();
    }
}
