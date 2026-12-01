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
            'notes' => ['required', 'string', 'max:1000'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.required' => 'Catatan kondisi alat wajib diisi.',
            'notes.max' => 'Catatan kondisi alat maksimal 1000 karakter.',
            'photo.required' => 'Foto bukti pengembalian wajib diunggah.',
            'photo.image' => 'Foto bukti harus berupa gambar.',
            'photo.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto bukti maksimal 4 MB.',
        ];
    }
}
