<?php

namespace App\Actions\Warehouse;

use App\Models\Container;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UpdateContainerAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Container $container, array $data, User $user): Container
    {
        $manifest = $data['manifest'] ?? null;
        unset($data['manifest']);

        if ($manifest instanceof UploadedFile) {
            if ($container->manifest_doc_path) {
                Storage::disk('local')->delete($container->manifest_doc_path);
            }

            $data['manifest_doc_path'] = $manifest->store('manifests', 'local');
        }

        if (isset($data['status']) && $data['status'] === 'VERIFIED' && ! $container->verified_at) {
            $data['verified_by'] = $user->id;
            $data['verified_at'] = now();
        }

        $container->update($data);

        return $container->refresh();
    }
}
