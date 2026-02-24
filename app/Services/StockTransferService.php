<?php

namespace App\Services;

use App\Events\LowStockDetected;
use App\Models\Stock;
use App\Models\StockTransfer;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return StockTransfer::with(['inventoryItem', 'fromWarehouse', 'toWarehouse'])
            ->latest('transferred_at')
            ->paginate($perPage);
    }

    /**
     * Execute a stock transfer between two warehouses atomically.
     * - Validates sufficient quantity exists at the source.
     * - Deducts from source, increments destination.
     * - Fires LowStockDetected if source qty drops to/below threshold.
     * - Clears cached inventory for both warehouses.
     *
     * @throws ValidationException
     */
    public function transfer(array $data): StockTransfer
    {
        $transfer = DB::transaction(function () use ($data) {
            $source = Stock::where('warehouse_id', $data['from_warehouse_id'])
                ->where('inventory_item_id', $data['inventory_item_id'])
                ->lockForUpdate()
                ->first();

            if (! $source || $source->quantity < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock in the source warehouse.',
                ]);
            }

            // Deduct from source
            $source->decrement('quantity', $data['quantity']);
            $source->refresh();

            // Add to destination (create record if it does not exist yet)
            Stock::firstOrCreate(
                [
                    'warehouse_id'      => $data['to_warehouse_id'],
                    'inventory_item_id' => $data['inventory_item_id'],
                ],
                ['quantity' => 0]
            )->increment('quantity', $data['quantity']);

            $transfer = StockTransfer::create($data);

            return [$transfer, $source];
        });

        [$stockTransfer, $source] = $transfer;

        // Invalidate caches for both warehouses
        Cache::forget(StockService::cacheKey($data['from_warehouse_id']));
        Cache::forget(StockService::cacheKey($data['to_warehouse_id']));

        // Fire low-stock event if source is now below threshold
        $threshold = (int) config('inventory.low_stock_threshold', 5);
        if ($source->quantity <= $threshold) {
            $source->load(['warehouse', 'inventoryItem']);
            LowStockDetected::dispatch($source);
        }

        return $stockTransfer->load(['inventoryItem', 'fromWarehouse', 'toWarehouse']);
    }
}
