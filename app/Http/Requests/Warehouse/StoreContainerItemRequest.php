<?php

namespace App\Http\Requests\Warehouse;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContainerItemRequest extends FormRequest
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
        $container = $this->route('container');

        return [
            'sku_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('container_items', 'sku_code')
                    ->where('container_id', $container?->id)
                    ->whereNull('deleted_at'),
            ],
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'quantity_initial' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit' => ['required', 'string', 'max:20'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'condition_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku_code.unique' => 'SKU tersebut sudah ada di kontainer ini.',
            'quantity_initial.min' => 'Jumlah awal minimal 1.',
        ];
    }
}
