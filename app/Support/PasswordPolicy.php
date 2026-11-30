<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    public static function rule(): Password
    {
        return Password::min(10)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised();
    }

    /**
     * @return array<int, mixed>
     */
    public static function rules(bool $required = true): array
    {
        return $required
            ? ['required', 'string', 'confirmed', self::rule()]
            : ['nullable', 'string', 'confirmed', self::rule()];
    }
}
