<?php

namespace App\Services;

use App\Events\LowStockDetected;
use App\Filters\StockFilter;
use App\Models\Stock;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class StockService
{
    /**
     * Plain paginated list (no filters) — used by StockController.
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Stock::with(['warehouse', 'inventoryItem'])->paginate($perPage);
    }

    /**
     * Filtered & paginated cross-warehouse inventory list.
     *
     * Accepted filter keys:
     *   warehouse_id  – restrict to one warehouse
     *   search        – partial match on item name
     *   sku           – exact SKU match
     *   min_quantity  – minimum stock quantity
     *   max_quantity  – maximum stock quantity
     *   sort_by       – quantity | created_at | updated_at  (default: created_at)
     *   sort_dir      – asc | desc  (default: desc)
     *   per_page      – 1-100  (default: 15)
     */
    public function paginateFiltered(array $filters = []): LengthAwarePaginator
    {
        $perPage = min((int) ($filters['per_page'] ?? 15), 100);

        $query = Stock::with(['warehouse', 'inventoryItem']);

        (new StockFilter($filters))->apply($query);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Return all stocks for a warehouse (used by the cached endpoint).
     * Filters produce a direct DB query, bypassing cache.
     */
    public function warehouseInventory(int $warehouseId, array $filters = []): Collection|LengthAwarePaginator
    {
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();

        if ($hasFilters) {
            $perPage = min((int) ($filters['per_page'] ?? 15), 100);
            $filters['warehouse_id'] = $warehouseId;

            $query = Stock::with(['warehouse', 'inventoryItem']);
            (new StockFilter($filters))->apply($query);

            return $query->paginate($perPage)->withQueryString();
        }

        $ttl      = (int) config('inventory.cache_ttl', 300);
        $cacheKey = self::cacheKey($warehouseId);

        return Cache::remember($cacheKey, $ttl, function () use ($warehouseId) {
            return Stock::with('inventoryItem')
                ->where('warehouse_id', $warehouseId)
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function create(array $data): Stock
    {
        $stock = Stock::create($data);
        $stock->load(['warehouse', 'inventoryItem']);

        $this->invalidateWarehouseCache($stock->warehouse_id);
        $this->dispatchIfLowStock($stock);

        return $stock;
    }

    public function update(Stock $stock, array $data): Stock
    {
        $stock->update($data);
        $stock->load(['warehouse', 'inventoryItem']);

        $this->invalidateWarehouseCache($stock->warehouse_id);
        $this->dispatchIfLowStock($stock);

        return $stock;
    }

    public function delete(Stock $stock): void
    {
        $warehouseId = $stock->warehouse_id;
        $stock->delete();

        $this->invalidateWarehouseCache($warehouseId);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public static function cacheKey(int $warehouseId): string
    {
        return "warehouse:{$warehouseId}:inventory";
    }

    private function invalidateWarehouseCache(int $warehouseId): void
    {
        Cache::forget(self::cacheKey($warehouseId));
    }

    private function dispatchIfLowStock(Stock $stock): void
    {
        $threshold = (int) config('inventory.low_stock_threshold', 5);

        if ($stock->quantity <= $threshold) {
            LowStockDetected::dispatch($stock);
        }
    }
}
