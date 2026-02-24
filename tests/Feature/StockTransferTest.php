<?php

use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;

test('authenticated user can perform a successful stock transfer', function () {
    $user        = User::factory()->create();
    $source      = Stock::factory()->create(['quantity' => 20]);
    $destination = Warehouse::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/stock-transfers', [
             'from_warehouse_id' => $source->warehouse_id,
             'to_warehouse_id'   => $destination->id,
             'inventory_item_id' => $source->inventory_item_id,
             'quantity'          => 7,
             'transferred_at'    => now()->toDateTimeString(),
         ])
         ->assertStatus(201)
         ->assertJsonPath('data.quantity', 7);

    // Source stock decremented
    expect($source->fresh()->quantity)->toBe(13);

    // Destination stock created with the transferred quantity
    $this->assertDatabaseHas('stocks', [
        'warehouse_id'      => $destination->id,
        'inventory_item_id' => $source->inventory_item_id,
        'quantity'          => 7,
    ]);

    // Transfer record persisted
    $this->assertDatabaseHas('stock_transfers', [
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
        'quantity'          => 7,
    ]);
});

test('unauthenticated user cannot create a stock transfer', function () {
    $source      = Stock::factory()->create(['quantity' => 10]);
    $destination = Warehouse::factory()->create();

    $this->postJson('/api/stock-transfers', [
        'from_warehouse_id' => $source->warehouse_id,
        'to_warehouse_id'   => $destination->id,
        'inventory_item_id' => $source->inventory_item_id,
        'quantity'          => 3,
        'transferred_at'    => now()->toDateTimeString(),
    ])->assertStatus(401);
});

test('stock transfer fails with 422 when quantity exceeds source stock via API', function () {
    $user        = User::factory()->create();
    $source      = Stock::factory()->create(['quantity' => 5]);
    $destination = Warehouse::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/stock-transfers', [
             'from_warehouse_id' => $source->warehouse_id,
             'to_warehouse_id'   => $destination->id,
             'inventory_item_id' => $source->inventory_item_id,
             'quantity'          => 50,
             'transferred_at'    => now()->toDateTimeString(),
         ])
         ->assertStatus(422)
         ->assertJsonPath('errors.quantity.0', 'Insufficient stock in the source warehouse.');
});
