<?php

namespace App\Services;

use App\Filters\InventoryItemFilter;
use App\Models\InventoryItem;
use Illuminate\Pagination\LengthAwarePaginator;

class InventoryItemService
{
    /**
     * Return a paginated, optionally filtered list of inventory items.
     *
     * Accepted filter keys:
     *   search    – partial name match
     *   sku       – exact SKU
     *   min_price – minimum unit_price
     *   max_price – maximum unit_price
     *   sort_by   – column to sort by (default: created_at)
     *   sort_dir  – asc|desc (default: desc)
     *   per_page  – items per page (default: 15, max: 100)
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = min((int) ($filters['per_page'] ?? 15), 100);

        $query = InventoryItem::query();

        (new InventoryItemFilter($filters))->apply($query);

        return $query->paginate($perPage)->withQueryString();
    }

    public function create(array $data): InventoryItem
    {
        return InventoryItem::create($data);
    }

    public function update(InventoryItem $item, array $data): InventoryItem
    {
        $item->update($data);

        return $item->fresh();
    }

    public function delete(InventoryItem $item): void
    {
        $item->delete();
    }
}
