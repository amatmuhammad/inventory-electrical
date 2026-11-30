<?php

namespace App\Http\Requests;

use App\Enums\DivisionEnum;
use App\Enums\RoleEnum;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'string', 'max:30', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(RoleEnum::class)],
            'primary_division' => ['required', Rule::enum(DivisionEnum::class)],
            'is_active' => ['boolean'],
            'password' => PasswordPolicy::rules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
