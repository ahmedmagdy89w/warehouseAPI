<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockTransferRequest;
use App\Http\Resources\StockTransferResource;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return StockTransferResource::collection($this->service->paginate());
    }

    public function store(StoreStockTransferRequest $request): JsonResponse
    {
        $transfer = $this->service->transfer($request->validated());

        return (new StockTransferResource($transfer))
            ->response()
            ->setStatusCode(201);
    }

    public function show(StockTransfer $stockTransfer): StockTransferResource
    {
        return new StockTransferResource(
            $stockTransfer->load(['inventoryItem', 'fromWarehouse', 'toWarehouse'])
        );
    }
}
