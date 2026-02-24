<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Http\Resources\StockResource;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    public function __construct(private readonly StockService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return StockResource::collection($this->service->paginate());
    }

    public function store(StoreStockRequest $request): JsonResponse
    {
        $stock = $this->service->create($request->validated());

        return (new StockResource($stock))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Stock $stock): StockResource
    {
        return new StockResource($stock->load(['warehouse', 'inventoryItem']));
    }

    public function update(UpdateStockRequest $request, Stock $stock): StockResource
    {
        $stock = $this->service->update($stock, $request->validated());

        return new StockResource($stock);
    }

    public function destroy(Stock $stock): Response
    {
        $this->service->delete($stock);

        return response()->noContent();
    }
}
