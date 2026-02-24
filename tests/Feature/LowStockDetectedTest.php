<?php

use App\Events\LowStockDetected;
use App\Listeners\SendLowStockNotification;
use App\Mail\LowStockAlert;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\StockTransferService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

// ---------------------------------------------------------------------------
// 1. Event is dispatched when source stock falls to/below the threshold
// ---------------------------------------------------------------------------
test('LowStockDetected is dispatched after a transfer drops source stock to the threshold', function () {
    Event::fake([LowStockDetected::class]);

    $threshold   = (int) config('inventory.low_stock_threshold', 5);
    $source      = Stock::factory()->create(['quantity' => $threshold + 2]); // e.g. 7
    $destination = Warehouse::factory()->create();

    $service = new StockTransferService();
    $service->transfer([
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
        'inventory_item_id' => $source->inventory_item_id,
        'quantity'          => 2, // source drops to exactly $threshold
        'notes'             => null,
        'transferred_at'    => now()->toDateTimeString(),
    ]);

    Event::assertDispatched(LowStockDetected::class, function (LowStockDetected $event) use ($source, $threshold) {
        return $event->stock->id === $source->id
            && $event->stock->quantity <= $threshold;
    });
});

// ---------------------------------------------------------------------------
// 2. LowStockDetected is NOT dispatched when source stock stays above threshold
// ---------------------------------------------------------------------------
test('LowStockDetected is not dispatched when stock remains above the threshold', function () {
    Event::fake([LowStockDetected::class]);

    $threshold   = (int) config('inventory.low_stock_threshold', 5);
    $source      = Stock::factory()->create(['quantity' => $threshold + 10]); // e.g. 15
    $destination = Warehouse::factory()->create();

    $service = new StockTransferService();
    $service->transfer([
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
        'inventory_item_id' => $source->inventory_item_id,
        'quantity'          => 1, // source drops to $threshold + 9 — still well above
        'notes'             => null,
        'transferred_at'    => now()->toDateTimeString(),
    ]);

    Event::assertNotDispatched(LowStockDetected::class);
});

// ---------------------------------------------------------------------------
// 3. SendLowStockNotification listener implements ShouldQueue (queued correctly)
// ---------------------------------------------------------------------------
test('SendLowStockNotification implements ShouldQueue so it is always handled asynchronously', function () {
    expect(new SendLowStockNotification())
        ->toBeInstanceOf(ShouldQueue::class);
});

// ---------------------------------------------------------------------------
// 4. LowStockDetected triggers the LowStockAlert mailable to be queued
// ---------------------------------------------------------------------------
test('dispatching LowStockDetected causes LowStockAlert mail to be queued', function () {
    Mail::fake();

    $threshold   = (int) config('inventory.low_stock_threshold', 5);
    $source      = Stock::factory()->create(['quantity' => $threshold + 1]);
    $destination = Warehouse::factory()->create();

    $service = new StockTransferService();
    $service->transfer([
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
        'inventory_item_id' => $source->inventory_item_id,
        'quantity'          => 1, // drops to exactly $threshold
        'notes'             => null,
        'transferred_at'    => now()->toDateTimeString(),
    ]);

    // The listener calls Mail::to(...)->queue() so the mailable must be captured
    Mail::assertQueued(\App\Mail\LowStockAlert::class);
});
