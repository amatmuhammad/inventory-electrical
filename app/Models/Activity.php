<?php

namespace App\Models;

use RuntimeException;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    /**
     * Audit log bersifat immutable: perubahan dan penghapusan ditolak.
     */
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Audit log bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Audit log bersifat immutable dan tidak dapat dihapus.');
        });
    }
}
