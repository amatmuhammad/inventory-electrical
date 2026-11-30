<?php

namespace App\Http\Requests\Warehouse;

use App\Enums\ContainerStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContainerRequest extends FormRequest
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
            'container_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('containers', 'container_number')->ignore($this->route('container')),
            ],
            'seal_number' => ['nullable', 'string', 'max:50'],
            'arrival_date' => ['required', 'date'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'delivery_note_number' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::enum(ContainerStatusEnum::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'manifest' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
