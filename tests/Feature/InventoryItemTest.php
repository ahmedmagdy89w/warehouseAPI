<?php

use App\Models\InventoryItem;
use App\Models\User;

// ---------------------------------------------------------------------------
// List & search
// ---------------------------------------------------------------------------
test('anyone can list inventory items', function () {
    InventoryItem::factory()->count(4)->create();

    $this->getJson('/api/inventory-items')
         ->assertOk()
         ->assertJsonCount(4, 'data');
});

test('inventory items list can be filtered by search term', function () {
    InventoryItem::factory()->create(['name' => 'Blue Widget', 'sku' => 'BW-001']);
    InventoryItem::factory()->create(['name' => 'Red Sprocket', 'sku' => 'RS-002']);

    $this->getJson('/api/inventory-items?search=widget')
         ->assertOk()
         ->assertJsonCount(1, 'data')
         ->assertJsonPath('data.0.name', 'Blue Widget');
});

test('inventory items list can be filtered by exact SKU', function () {
    InventoryItem::factory()->create(['sku' => 'FIND-ME']);
    InventoryItem::factory()->create(['sku' => 'OTHER-01']);

    $this->getJson('/api/inventory-items?sku=FIND-ME')
         ->assertOk()
         ->assertJsonCount(1, 'data')
         ->assertJsonPath('data.0.sku', 'FIND-ME');
});

test('inventory items list can be filtered by price range', function () {
    InventoryItem::factory()->create(['unit_price' => 5.00]);
    InventoryItem::factory()->create(['unit_price' => 50.00]);
    InventoryItem::factory()->create(['unit_price' => 150.00]);

    $this->getJson('/api/inventory-items?min_price=10&max_price=100')
         ->assertOk()
         ->assertJsonCount(1, 'data');
});

// ---------------------------------------------------------------------------
// Show
// ---------------------------------------------------------------------------
test('anyone can view a single inventory item', function () {
    $item = InventoryItem::factory()->create(['name' => 'Precision Gear', 'sku' => 'PG-777']);

    $this->getJson("/api/inventory-items/{$item->id}")
         ->assertOk()
         ->assertJsonPath('data.name', 'Precision Gear')
         ->assertJsonPath('data.sku', 'PG-777');
});

test('show returns 404 for a non-existent inventory item', function () {
    $this->getJson('/api/inventory-items/99999')
         ->assertNotFound();
});

// ---------------------------------------------------------------------------
// Create
// ---------------------------------------------------------------------------
test('authenticated user can create an inventory item', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/inventory-items', [
             'name'       => 'Turbo Valve',
             'sku'        => 'TV-100',
             'unit_price' => 29.99,
         ])
         ->assertStatus(201)
         ->assertJsonPath('data.name', 'Turbo Valve')
         ->assertJsonPath('data.sku', 'TV-100');

    $this->assertDatabaseHas('inventory_items', ['sku' => 'TV-100']);
});

test('unauthenticated user cannot create an inventory item', function () {
    $this->postJson('/api/inventory-items', ['name' => 'Smuggled Part', 'sku' => 'SP-000'])
         ->assertUnauthorized();
});

test('inventory item creation fails when SKU is duplicate', function () {
    $user = User::factory()->create();
    InventoryItem::factory()->create(['sku' => 'DUPE-SKU']);

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/inventory-items', ['name' => 'Another Item', 'sku' => 'DUPE-SKU'])
         ->assertStatus(422)
         ->assertJsonValidationErrors(['sku']);
});

test('inventory item creation fails when name is missing', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/inventory-items', ['sku' => 'NO-NAME-01'])
         ->assertStatus(422)
         ->assertJsonValidationErrors(['name']);
});

// ---------------------------------------------------------------------------
// Update
// ---------------------------------------------------------------------------
test('authenticated user can update an inventory item', function () {
    $user = User::factory()->create();
    $item = InventoryItem::factory()->create(['name' => 'Old Part', 'sku' => 'OLD-01']);

    $this->actingAs($user, 'sanctum')
         ->putJson("/api/inventory-items/{$item->id}", [
             'name'       => 'New Part',
             'sku'        => 'OLD-01', // same SKU is allowed
             'unit_price' => 5.00,
         ])
         ->assertOk()
         ->assertJsonPath('data.name', 'New Part');
});

test('inventory item update rejects a SKU already used by another item', function () {
    $user    = User::factory()->create();
    $item1   = InventoryItem::factory()->create(['sku' => 'AAA-001']);
    $item2   = InventoryItem::factory()->create(['sku' => 'BBB-002']);

    $this->actingAs($user, 'sanctum')
         ->putJson("/api/inventory-items/{$item2->id}", [
             'name' => 'Conflict',
             'sku'  => 'AAA-001', // taken by $item1
         ])
         ->assertStatus(422)
         ->assertJsonValidationErrors(['sku']);
});

test('unauthenticated user cannot update an inventory item', function () {
    $item = InventoryItem::factory()->create();

    $this->putJson("/api/inventory-items/{$item->id}", ['name' => 'Hacked', 'sku' => 'HC-000'])
         ->assertUnauthorized();
});

// ---------------------------------------------------------------------------
// Delete
// ---------------------------------------------------------------------------
test('authenticated user can delete an inventory item', function () {
    $user = User::factory()->create();
    $item = InventoryItem::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->deleteJson("/api/inventory-items/{$item->id}")
         ->assertNoContent();

    $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
});

test('unauthenticated user cannot delete an inventory item', function () {
    $item = InventoryItem::factory()->create();

    $this->deleteJson("/api/inventory-items/{$item->id}")
         ->assertUnauthorized();
});
