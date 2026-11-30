<?php

namespace App\Actions\Electrical;

use App\Models\ElectricalTool;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StoreElectricalToolAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $user): ElectricalTool
    {
        $image = $data['image'] ?? null;
        unset($data['image']);

        if ($image instanceof UploadedFile) {
            $data['image_path'] = $image->store('tools', 'public');
        }

        $data['total_stock'] = (int) $data['total_stock'];
        $data['available_stock'] = $data['total_stock'];

        $tool = ElectricalTool::create($data);

        app(AuditLogger::class)->record(
            'electrical',
            'tool_created',
            "Alat {$tool->tool_code} ditambahkan ke katalog",
            $tool,
            ['tool_code' => $tool->tool_code, 'total_stock' => $tool->total_stock],
            $user,
        );

        return $tool;
    }
}
