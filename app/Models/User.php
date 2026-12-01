<?php

namespace App\Models;

use App\Enums\DivisionEnum;
use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, HasRoles, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'phone_number',
        'password',
        'primary_division',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'primary_division' => DivisionEnum::class,
            'is_active' => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function containers(): HasMany
    {
        return $this->hasMany(Container::class, 'created_by');
    }

    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class, 'handled_by');
    }

    public function borrowTransactions(): HasMany
    {
        return $this->hasMany(BorrowTransaction::class, 'borrower_id');
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }

    public function primaryRole(): ?RoleEnum
    {
        $role = $this->roles->first()?->name;

        return $role ? RoleEnum::tryFrom($role) : null;
    }

    public function primaryRoleLabel(): string
    {
        return $this->primaryRole()?->label() ?? 'Tanpa Role';
    }

    public function division(): DivisionEnum
    {
        return $this->primary_division ?? DivisionEnum::UMUM;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleEnum::SUPER_ADMIN->value);
    }

    public function isDivisionHead(): bool
    {
        return $this->hasAnyRole([
            RoleEnum::KADIV_ELEKTRIKAL->value,
            RoleEnum::KADIV_GUDANG->value,
        ]);
    }

    public function requiresTwoFactor(): bool
    {
        if ($this->isSuperAdmin() || $this->isDivisionHead()) {
            return true;
        }

        $role = $this->primaryRole();

        return $role?->requiresTwoFactor() ?? false;
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return ! is_null($this->two_factor_secret) && ! is_null($this->two_factor_confirmed_at);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function whatsappUrl(): ?string
    {
        if (! $this->phone_number) {
            return null;
        }

        $number = preg_replace('/[^0-9]/', '', $this->phone_number);

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        }

        return 'https://wa.me/'.$number;
    }
}
