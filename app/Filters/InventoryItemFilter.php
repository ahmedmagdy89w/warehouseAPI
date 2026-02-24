<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

/**
 * Responsible solely for applying search/filter constraints
 * to an InventoryItem query builder (Single Responsibility Principle).
 */
class InventoryItemFilter
{
    public function __construct(private readonly array $filters) {}

    public function apply(Builder $query): Builder
    {
        $this->filterByName($query)
             ->filterBySku($query)
             ->filterByMinPrice($query)
             ->filterByMaxPrice($query)
             ->applySorting($query);

        return $query;
    }

    private function filterByName(Builder $query): static
    {
        if (filled($this->filters['search'] ?? null)) {
            $query->where('name', 'like', '%' . $this->filters['search'] . '%');
        }

        return $this;
    }

    private function filterBySku(Builder $query): static
    {
        if (filled($this->filters['sku'] ?? null)) {
            $query->where('sku', $this->filters['sku']);
        }

        return $this;
    }

    private function filterByMinPrice(Builder $query): static
    {
        if (isset($this->filters['min_price'])) {
            $query->where('unit_price', '>=', $this->filters['min_price']);
        }

        return $this;
    }

    private function filterByMaxPrice(Builder $query): static
    {
        if (isset($this->filters['max_price'])) {
            $query->where('unit_price', '<=', $this->filters['max_price']);
        }

        return $this;
    }

    private function applySorting(Builder $query): static
    {
        $sortBy  = $this->filters['sort_by']  ?? 'created_at';
        $sortDir = $this->filters['sort_dir'] ?? 'desc';

        $query->orderBy($sortBy, $sortDir);

        return $this;
    }
}
