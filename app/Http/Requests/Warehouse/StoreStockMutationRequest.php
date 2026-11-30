<?php

namespace App\Http\Requests\Warehouse;

use App\Enums\StockMutationTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMutationRequest extends FormRequest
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
            'type' => ['required', Rule::enum(StockMutationTypeEnum::class)],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis mutasi wajib dipilih.',
            'quantity.required' => 'Jumlah wajib diisi.',
        ];
    }
}
