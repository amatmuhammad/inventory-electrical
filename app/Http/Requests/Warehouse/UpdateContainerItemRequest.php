<?php

namespace App\Http\Requests\Warehouse;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContainerItemRequest extends FormRequest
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
        $item = $this->route('item');

        return [
            'sku_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('container_items', 'sku_code')
                    ->where('container_id', $item?->container_id)
                    ->whereNull('deleted_at')
                    ->ignore($item),
            ],
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'condition_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
