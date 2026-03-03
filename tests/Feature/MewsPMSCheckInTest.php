<?php

/**
 * Check-in flow tests for the Mews PMS provider.
 *
 * Uses the stubbed Mews API defined in MewsApiServiceProvider.
 * Stub data is seeded via DatabaseSeeder (RES-004, RES-005, RES-006).
 */

namespace Tests\Feature;

use App\Models\Hotel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MewsPMSCheckInTest extends TestCase
{
    use RefreshDatabase;

    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->hotel = Hotel::where('pms_provider', 'mews')->first();
    }

    public function test_successful_check_in(): void
    {
        // RES-004 → mews_res_001: Confirmed + room-mews-101 Clean = should succeed
        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, 'RES-004')
        );

        $response->assertOk();
    }

    public function test_check_in_fails_when_reservation_already_checked_in(): void
    {
        // RES-005 → mews_res_002: Started (already checked in) = should fail
        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, 'RES-005')
        );

        $response->assertUnprocessable();
        $response->assertJsonPath('error', "Reservation is in state 'Started' and is therefore not in a valid state to check-in.");
    }

    public function test_check_in_fails_when_room_not_inspected(): void
    {
        // RES-006 → mews_res_003: Confirmed but room-mews-103 Dirty = should fail
        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, 'RES-006')
        );

        $response->assertUnprocessable();
        $response->assertJsonPath('error', "Room is in state 'Dirty' and is therefore not in a valid state to check-in.");
    }

    public function test_check_in_fails_for_unknown_reservation(): void
    {
        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, 'UNKNOWN-RES')
        );

        $response->assertNotFound();
    }

    public function test_check_in_fails_for_unknown_hotel(): void
    {
        $response = $this->postJson('/api/hotels/non-existent-uuid/reservations/1/check-in');

        $response->assertNotFound();
    }
}
