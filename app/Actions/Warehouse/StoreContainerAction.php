<?php

namespace App\Actions\Warehouse;

use App\Models\Container;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StoreContainerAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $user): Container
    {
        $manifest = $data['manifest'] ?? null;
        unset($data['manifest']);

        if ($manifest instanceof UploadedFile) {
            $data['manifest_doc_path'] = $manifest->store('manifests', 'local');
        }

        $data['created_by'] = $user->id;

        return Container::create($data);
    }
}
