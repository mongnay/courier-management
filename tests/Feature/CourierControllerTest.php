<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierControllerTest extends TestCase
{
    use RefreshDatabase;

    // ── Helper ───────────────────────────────────────────────────

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'          => 'Budiono Hadi Agung',
            'email'         => 'budi@example.com',
            'phone'         => '081234567890',
            'nik'           => '3578010101900001',
            'level'         => 2,
            'vehicle_type'  => 'motor',
            'vehicle_plate' => 'L 1234 ABC',
            'status'        => 'active',
            'joined_at'     => '2023-01-15',
        ], $overrides);
    }

    // ── INDEX ────────────────────────────────────────────────────

    public function test_index_returns_paginated_list(): void
    {
        Courier::factory(20)->create();

        $response = $this->getJson('/api/couriers');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'current_page',
                'per_page',
                'total',
                'last_page',
            ]);
    }

    public function test_index_default_sort_by_name(): void
    {
        Courier::factory()->create(['name' => 'Zara']);
        Courier::factory()->create(['name' => 'Andi']);
        Courier::factory()->create(['name' => 'Miko']);

        $response = $this->getJson('/api/couriers?per_page=100');

        $names = collect($response->json('data'))->pluck('name')->values();
        $this->assertEquals($names->sort()->values()->toArray(), $names->toArray());
    }

    public function test_index_sort_by_date_when_requested(): void
    {
        Courier::factory(5)->create();

        $response = $this->getJson('/api/couriers?sort=date&per_page=100');

        $response->assertOk();

        $dates = collect($response->json('data'))->pluck('created_at')->values();
        // Descending: each date should be >= the next
        for ($i = 0; $i < $dates->count() - 1; $i++) {
            $this->assertGreaterThanOrEqual($dates[$i + 1], $dates[$i]);
        }
    }

    public function test_index_search_by_name_tokens(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Budi Santoso']);
        Courier::factory()->create(['name' => 'Agung Wijaya']);


        $response = $this->getJson('/api/couriers?search=budi+agung&per_page=100');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name');
        $this->assertContains('Budiono Hadi Agung', $names);
        $this->assertNotContains('Budi Santoso', $names);
        $this->assertNotContains('Agung Wijaya', $names);
    }

    public function test_index_filter_by_level(): void
    {
        Courier::factory()->create(['level' => 1]);
        Courier::factory()->create(['level' => 2]);
        Courier::factory()->create(['level' => 3]);
        Courier::factory()->create(['level' => 4]);

        $response = $this->getJson('/api/couriers?level=2,3&per_page=100');

        $response->assertOk();
        $levels = collect($response->json('data'))->pluck('level')->unique()->values();
        $this->assertEqualsCanonicalizing([2, 3], $levels->toArray());
    }

    // ── SHOW

    public function test_show_returns_courier_data(): void
    {
        $courier = Courier::factory()->create();

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.name', $courier->name);
    }

    public function test_show_returns_404_for_missing_courier(): void
    {
        $this->getJson('/api/couriers/9999')->assertNotFound();
    }

    // ── STORE

    public function test_store_creates_courier_and_persists_to_database(): void
    {
        $payload = $this->validPayload();

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', $payload['name'])
            ->assertJsonPath('data.email', $payload['email']);

        // Verify data actually in DB
        $this->assertDatabaseHas('couriers', [
            'email' => $payload['email'],
            'nik'   => $payload['nik'],
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->postJson('/api/couriers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'nik', 'level', 'vehicle_type', 'vehicle_plate', 'joined_at']);
    }

    public function test_store_validates_unique_email(): void
    {
        Courier::factory()->create(['email' => 'budi@example.com']);

        $this->postJson('/api/couriers', $this->validPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_validates_level_range(): void
    {
        $this->postJson('/api/couriers', $this->validPayload(['level' => 6]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);

        $this->postJson('/api/couriers', $this->validPayload(['level' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_store_validates_nik_must_be_16_digits(): void
    {
        $this->postJson('/api/couriers', $this->validPayload(['nik' => '123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nik']);
    }

    // ── UPDATE

    public function test_update_modifies_courier_and_persists_to_database(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->putJson("/api/couriers/{$courier->id}", [
            'name'  => 'Updated Name',
            'level' => 5,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.level', 5);

        $this->assertDatabaseHas('couriers', [
            'id'    => $courier->id,
            'name'  => 'Updated Name',
            'level' => 5,
        ]);
    }

    public function test_update_validates_unique_email_ignores_self(): void
    {
        $courier = Courier::factory()->create(['email' => 'original@example.com']);

        // Updating with the same email should be fine
        $this->putJson("/api/couriers/{$courier->id}", ['email' => 'original@example.com'])
            ->assertOk();
    }

    public function test_update_validates_invalid_vehicle_type(): void
    {
        $courier = Courier::factory()->create();

        $this->putJson("/api/couriers/{$courier->id}", ['vehicle_type' => 'jet'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_type']);
    }

    // ── DESTROY ──────────────────────────────────────────────────

    public function test_destroy_soft_deletes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $this->deleteJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Courier deleted successfully.');

        // Record gone from normal queries
        $this->assertSoftDeleted('couriers', ['id' => $courier->id]);

        // Double-check via show (should 404)
        $this->getJson("/api/couriers/{$courier->id}")->assertNotFound();
    }
}
