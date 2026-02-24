<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockTransferRequest extends FormRequest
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
            'inventory_item_id'  => ['required', 'integer', 'exists:inventory_items,id'],
            'from_warehouse_id'  => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id'    => ['required', 'integer', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'quantity'           => ['required', 'integer', 'min:1'],
            'notes'              => ['nullable', 'string'],
            'transferred_at'     => ['required', 'date'],
        ];
    }
}
