<?php

namespace App\Http\Requests\Electrical;

use Illuminate\Foundation\Http\FormRequest;

class ExtendBorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('borrow.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'return_due_at' => ['required', 'date', 'after:now'],
        ];
    }
}
