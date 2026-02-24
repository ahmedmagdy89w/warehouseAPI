<?php

use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\StockTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('transfer throws ValidationException when quantity exceeds available stock', function () {
    // Source warehouse has only 5 units
    $source      = Stock::factory()->create(['quantity' => 5]);
    $destination = Warehouse::factory()->create();

    $service = new StockTransferService();

    expect(fn () => $service->transfer([
        'from_warehouse_id'   => $source->warehouse_id,
        'to_warehouse_id'     => $destination->id,
        'inventory_item_id'   => $source->inventory_item_id,
        'quantity'            => 10, // more than the 5 available
        'notes'               => null,
        'transferred_at'      => now()->toDateTimeString(),
    ]))->toThrow(ValidationException::class);
});

test('transfer does not modify stock when quantity exceeds available stock', function () {
    $source            = Stock::factory()->create(['quantity' => 3]);
    $destination       = Warehouse::factory()->create();
    $originalSourceQty = $source->quantity;

    $service = new StockTransferService();

    try {
        $service->transfer([
            'from_warehouse_id'   => $source->warehouse_id,
            'to_warehouse_id'     => $destination->id,
            'inventory_item_id'   => $source->inventory_item_id,
            'quantity'            => 99,
            'notes'               => null,
            'transferred_at'      => now()->toDateTimeString(),
        ]);
    } catch (ValidationException) {
        // expected
    }

    // Source stock must be unchanged — transaction rolled back
    expect($source->fresh()->quantity)->toBe($originalSourceQty);

    // No transfer record should have been created
    $this->assertDatabaseMissing('stock_transfers', [
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
    ]);
});
