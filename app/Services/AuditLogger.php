<?php

namespace App\Services;

use App\Enums\DivisionEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;

class AuditLogger
{
    /**
     * Modul yang termasuk domain divisi tertentu.
     *
     * @var array<string, DivisionEnum>
     */
    public const MODULE_DIVISIONS = [
        'warehouse' => DivisionEnum::GUDANG,
        'electrical' => DivisionEnum::ELEKTRIKAL,
    ];

    public function decorate(ActivityContract $activity, string $module, ?bool $isCrossDivision = null): void
    {
        if (! $activity instanceof Model) {
            return;
        }

        $activity->setAttribute('module', $module);
        $activity->setAttribute('ip_address', request()?->ip());
        $activity->setAttribute('user_agent', Str::limit((string) request()?->userAgent(), 1000, ''));
        $activity->setAttribute('is_cross_division', $isCrossDivision ?? $this->isCrossDivision($module));
    }

    /**
     * Catat aktivitas manual dengan metadata keamanan & audit.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $module,
        string $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $causer = null,
        ?bool $isCrossDivision = null,
    ): void {
        $logger = activity('audit')
            ->event($event)
            ->withProperties($properties)
            ->tap(fn (ActivityContract $activity) => $this->decorate($activity, $module, $isCrossDivision));

        if ($subject) {
            $logger->performedOn($subject);
        }

        if ($causer) {
            $logger->causedBy($causer);
        }

        $logger->log($description);
    }

    public function isCrossDivision(string $module): bool
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return false;
        }

        if (! $user->isDivisionHead()) {
            return false;
        }

        $moduleDivision = self::MODULE_DIVISIONS[$module] ?? null;

        if (! $moduleDivision) {
            return false;
        }

        return $user->division() !== $moduleDivision;
    }

    /**
     * Label modul untuk tampilan audit log.
     */
    public static function moduleLabel(?string $module): string
    {
        return match ($module) {
            'auth' => 'Autentikasi',
            'warehouse' => 'Gudang',
            'electrical' => 'Elektrikal',
            'security' => 'Keamanan',
            'users' => 'Pengguna',
            default => 'Umum',
        };
    }
}
