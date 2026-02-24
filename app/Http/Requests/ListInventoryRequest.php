<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListInventoryRequest extends FormRequest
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
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'search'       => ['nullable', 'string', 'max:255'],
            'sku'          => ['nullable', 'string', 'max:100'],
            'min_quantity' => ['nullable', 'integer', 'min:0'],
            'max_quantity' => ['nullable', 'integer', 'min:0', 'gte:min_quantity'],
            'sort_by'      => ['nullable', 'string', 'in:quantity,created_at,updated_at'],
            'sort_dir'     => ['nullable', 'string', 'in:asc,desc'],
            'per_page'     => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
