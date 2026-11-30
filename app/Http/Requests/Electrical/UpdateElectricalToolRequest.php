<?php

namespace App\Http\Requests\Electrical;

use App\Enums\ToolStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateElectricalToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('electrical.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tool_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('electrical_tools', 'tool_code')->ignore($this->route('tool')),
            ],
            'tool_name' => ['required', 'string', 'max:150'],
            'brand_model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'total_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::enum(ToolStatusEnum::class)],
            'next_calibration_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
