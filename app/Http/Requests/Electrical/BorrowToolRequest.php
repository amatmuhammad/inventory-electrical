<?php

namespace App\Http\Requests\Electrical;

use Illuminate\Foundation\Http\FormRequest;

class BorrowToolRequest extends FormRequest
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
            'tool_id' => ['required', 'uuid', 'exists:electrical_tools,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'purpose_location' => ['required', 'string', 'max:255'],
            'return_due_at' => ['required', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purpose_location.required' => 'Lokasi proyek / keperluan wajib diisi.',
            'return_due_at.after' => 'Waktu pengembalian harus setelah waktu sekarang.',
        ];
    }
}
