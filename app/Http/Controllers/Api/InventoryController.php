<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListInventoryRequest;
use App\Http\Resources\StockResource;
use App\Services\StockService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InventoryController extends Controller
{
    public function __construct(private readonly StockService $service) {}

    /**
     * GET /api/v1/inventory
     *
     * Paginated inventory across ALL warehouses, with optional filters.
     *
     * Query params:
     *   ?warehouse_id=1       – restrict to one warehouse
     *   ?search=bolt          – partial item name match
     *   ?sku=ABC-01           – exact SKU match
     *   ?min_quantity=10      – minimum stock quantity
     *   ?max_quantity=500     – maximum stock quantity
     *   ?sort_by=quantity     – quantity | created_at | updated_at
     *   ?sort_dir=asc         – asc | desc
     *   ?per_page=25          – items per page (1-100)
     */
    public function index(ListInventoryRequest $request): AnonymousResourceCollection
    {
        $stocks = $this->service->paginateFiltered($request->validated());

        return StockResource::collection($stocks);
    }
}
