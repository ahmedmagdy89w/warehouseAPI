<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListInventoryItemRequest;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Http\Resources\InventoryItemResource;
use App\Models\InventoryItem;
use App\Services\InventoryItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InventoryItemController extends Controller
{
    public function __construct(private readonly InventoryItemService $service) {}

    /**
     * List inventory items with optional search/filter/sort/pagination.
     *
     * Query params:
     *   ?search=widget        – partial name match
     *   ?sku=ABC-01           – exact SKU
     *   ?min_price=10         – min unit_price
     *   ?max_price=100        – max unit_price
     *   ?sort_by=unit_price   – column (name|sku|unit_price|created_at)
     *   ?sort_dir=asc         – direction (asc|desc)
     *   ?per_page=25          – items per page (1-100)
     */
    public function index(ListInventoryItemRequest $request): AnonymousResourceCollection
    {
        $items = $this->service->paginate($request->validated());

        return InventoryItemResource::collection($items);
    }

    public function store(StoreInventoryItemRequest $request): InventoryItemResource
    {
        $item = $this->service->create($request->validated());

        return new InventoryItemResource($item);
    }

    public function show(InventoryItem $inventoryItem): InventoryItemResource
    {
        return new InventoryItemResource($inventoryItem);
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventoryItem): InventoryItemResource
    {
        $item = $this->service->update($inventoryItem, $request->validated());

        return new InventoryItemResource($item);
    }

    public function destroy(InventoryItem $inventoryItem): Response
    {
        $this->service->delete($inventoryItem);

        return response()->noContent();
    }
}
