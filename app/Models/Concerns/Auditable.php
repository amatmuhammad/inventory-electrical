<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait Auditable
{
    use LogsActivity;

    protected function activityModule(): string
    {
        return 'warehouse';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->activityModule())
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName): string => $this->getDescriptionForEvent($eventName));
    }

    public function tapActivity(ActivityContract $activity, string $eventName): void
    {
        app(AuditLogger::class)->decorate($activity, $this->activityModule());
    }
}
