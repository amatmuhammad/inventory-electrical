<?php

namespace App\Http\Requests\Warehouse;

use App\Enums\ContainerStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('warehouse.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'container_number' => ['required', 'string', 'max:50', 'unique:containers,container_number'],
            'seal_number' => ['nullable', 'string', 'max:50'],
            'arrival_date' => ['required', 'date'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'delivery_note_number' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::enum(ContainerStatusEnum::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'manifest' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'container_number.required' => 'Nomor kontainer wajib diisi.',
            'container_number.unique' => 'Nomor kontainer sudah terdaftar.',
            'arrival_date.required' => 'Tanggal kedatangan wajib diisi.',
            'manifest.mimes' => 'Manifest harus berupa PDF atau gambar (JPG, PNG, WEBP).',
            'manifest.max' => 'Ukuran manifest maksimal 10 MB.',
        ];
    }
}
