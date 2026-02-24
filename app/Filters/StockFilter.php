<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

/**
 * Applies search/filter/sort constraints to a Stock query builder.
 * Open for extension: add a new private method + call it from apply().
 */
class StockFilter
{
    public function __construct(private readonly array $filters) {}

    public function apply(Builder $query): Builder
    {
        $this->filterByWarehouse($query)
             ->filterByItemName($query)
             ->filterBySku($query)
             ->filterByMinQuantity($query)
             ->filterByMaxQuantity($query)
             ->applySorting($query);

        return $query;
    }

    private function filterByWarehouse(Builder $query): static
    {
        if (filled($this->filters['warehouse_id'] ?? null)) {
            $query->where('warehouse_id', $this->filters['warehouse_id']);
        }

        return $this;
    }

    private function filterByItemName(Builder $query): static
    {
        if (filled($this->filters['search'] ?? null)) {
            $query->whereHas('inventoryItem', function (Builder $q) {
                $q->where('name', 'like', '%' . $this->filters['search'] . '%');
            });
        }

        return $this;
    }

    private function filterBySku(Builder $query): static
    {
        if (filled($this->filters['sku'] ?? null)) {
            $query->whereHas('inventoryItem', function (Builder $q) {
                $q->where('sku', $this->filters['sku']);
            });
        }

        return $this;
    }

    private function filterByMinQuantity(Builder $query): static
    {
        if (isset($this->filters['min_quantity'])) {
            $query->where('quantity', '>=', $this->filters['min_quantity']);
        }

        return $this;
    }

    private function filterByMaxQuantity(Builder $query): static
    {
        if (isset($this->filters['max_quantity'])) {
            $query->where('quantity', '<=', $this->filters['max_quantity']);
        }

        return $this;
    }

    private function applySorting(Builder $query): static
    {
        $allowed  = ['quantity', 'created_at', 'updated_at'];
        $sortBy   = in_array($this->filters['sort_by']  ?? null, $allowed) ? $this->filters['sort_by']  : 'created_at';
        $sortDir  = in_array($this->filters['sort_dir'] ?? null, ['asc', 'desc'])  ? $this->filters['sort_dir'] : 'desc';

        $query->orderBy($sortBy, $sortDir);

        return $this;
    }
}
