<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'required', 'string', 'max:255'],
            'sku'         => ['sometimes', 'required', 'string', 'max:100', 'unique:inventory_items,sku,' . $this->route('inventory_item')?->id],
            'description' => ['nullable', 'string'],
            'unit_price'  => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
