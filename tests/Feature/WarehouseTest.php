<?php

use App\Models\User;
use App\Models\Warehouse;

// ---------------------------------------------------------------------------
// List
// ---------------------------------------------------------------------------
test('anyone can list warehouses', function () {
    Warehouse::factory()->count(3)->create();

    $this->getJson('/api/warehouses')
         ->assertOk()
         ->assertJsonCount(3, 'data');
});

// ---------------------------------------------------------------------------
// Show
// ---------------------------------------------------------------------------
test('anyone can view a single warehouse', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Alpha Hub', 'location' => 'Paris, FR']);

    $this->getJson("/api/warehouses/{$warehouse->id}")
         ->assertOk()
         ->assertJsonPath('data.name', 'Alpha Hub')
         ->assertJsonPath('data.location', 'Paris, FR');
});

test('show returns 404 for a non-existent warehouse', function () {
    $this->getJson('/api/warehouses/99999')
         ->assertNotFound();
});

// ---------------------------------------------------------------------------
// Create
// ---------------------------------------------------------------------------
test('authenticated user can create a warehouse', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/warehouses', ['name' => 'Beta Hub', 'location' => 'Berlin, DE'])
         ->assertStatus(201)
         ->assertJsonPath('data.name', 'Beta Hub')
         ->assertJsonPath('data.location', 'Berlin, DE');

    $this->assertDatabaseHas('warehouses', ['name' => 'Beta Hub']);
});

test('unauthenticated user cannot create a warehouse', function () {
    $this->postJson('/api/warehouses', ['name' => 'Gamma Hub', 'location' => 'Rome, IT'])
         ->assertUnauthorized();
});

test('warehouse creation fails with 422 when name is missing', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->postJson('/api/warehouses', ['location' => 'Rome, IT'])
         ->assertStatus(422)
         ->assertJsonValidationErrors(['name']);
});

// ---------------------------------------------------------------------------
// Update
// ---------------------------------------------------------------------------
test('authenticated user can update a warehouse', function () {
    $user      = User::factory()->create();
    $warehouse = Warehouse::factory()->create(['name' => 'Old Name']);

    $this->actingAs($user, 'sanctum')
         ->putJson("/api/warehouses/{$warehouse->id}", ['name' => 'New Name', 'location' => 'Oslo, NO'])
         ->assertOk()
         ->assertJsonPath('data.name', 'New Name');

    $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id, 'name' => 'New Name']);
});

test('authenticated user can partially update a warehouse via PATCH', function () {
    $user      = User::factory()->create();
    $warehouse = Warehouse::factory()->create(['name' => 'X Hub', 'location' => 'Lisbon, PT']);

    $this->actingAs($user, 'sanctum')
         ->patchJson("/api/warehouses/{$warehouse->id}", ['name' => 'X Hub Updated'])
         ->assertOk()
         ->assertJsonPath('data.name', 'X Hub Updated');
});

test('unauthenticated user cannot update a warehouse', function () {
    $warehouse = Warehouse::factory()->create();

    $this->putJson("/api/warehouses/{$warehouse->id}", ['name' => 'Hijacked', 'location' => 'Nowhere'])
         ->assertUnauthorized();
});

// ---------------------------------------------------------------------------
// Delete
// ---------------------------------------------------------------------------
test('authenticated user can delete a warehouse', function () {
    $user      = User::factory()->create();
    $warehouse = Warehouse::factory()->create();

    $this->actingAs($user, 'sanctum')
         ->deleteJson("/api/warehouses/{$warehouse->id}")
         ->assertNoContent();

    $this->assertDatabaseMissing('warehouses', ['id' => $warehouse->id]);
});

test('unauthenticated user cannot delete a warehouse', function () {
    $warehouse = Warehouse::factory()->create();

    $this->deleteJson("/api/warehouses/{$warehouse->id}")
         ->assertUnauthorized();
});
