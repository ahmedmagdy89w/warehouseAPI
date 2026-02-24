<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListWarehouseInventoryRequest;
use App\Http\Resources\StockResource;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WarehouseInventoryController extends Controller
{
    public function __construct(private readonly StockService $service) {}

    /**
     * GET /api/v1/warehouses/{warehouse}/inventory
     *
     * Returns inventory for a specific warehouse.
     *
     * When no filters are supplied the response is served from cache
     * (TTL: INVENTORY_CACHE_TTL env var, default 300 s).
     * Any filter parameter bypasses cache and queries the DB directly.
     *
     * Cache is invalidated automatically whenever stock for this
     * warehouse is created, updated, deleted, or transferred.
     *
     * Query params:
     *   ?search=bolt       – partial item name match
     *   ?sku=ABC-01        – exact SKU match
     *   ?min_quantity=10   – minimum quantity
     *   ?max_quantity=500  – maximum quantity
     *   ?sort_by=quantity  – quantity | created_at | updated_at
     *   ?sort_dir=asc      – asc | desc
     *   ?per_page=25       – items per page when filtering (1-100)
     */
    public function __invoke(
        ListWarehouseInventoryRequest $request,
        Warehouse $warehouse,
    ): AnonymousResourceCollection {
        $result = $this->service->warehouseInventory(
            $warehouse->id,
            $request->validated(),
        );

        return StockResource::collection($result);
    }
}
