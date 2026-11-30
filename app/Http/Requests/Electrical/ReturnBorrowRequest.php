<?php

namespace App\Http\Requests\Electrical;

use App\Enums\ReturnConditionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnBorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('borrow.return') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'condition' => ['required', Rule::enum(ReturnConditionEnum::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
