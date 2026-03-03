<?php

/**
 * PMS-agnostic check-in flow tests.
 *
 * Mocks both PmsApiFactory and PmsApi to isolate the controller's behaviour
 * from any concrete PMS implementation.
 */

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Reservation;
use App\Pms\Contracts\PmsApi;
use App\Pms\PmsApiFactory;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;
use \Closure;
use Illuminate\Foundation\Testing\WithFaker;

class CheckInTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private Hotel $hotel;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->hotel = Hotel::create([
            'uuid' => $this->faker->uuid(),
            'name' => $this->faker->company(),
            'pms_provider' => $this->faker->randomElement(['legacy', 'mews']),
        ]);

        $this->hotel->makeCurrent();

        $this->reservation = Reservation::create([
            'id' => $this->faker->uuid(),
            'hotel_id' => $this->hotel->id,
            'pms_reservation_id' => $this->faker->uuid(),
            'pms_resource_id' => $this->faker->uuid(),
            'guest_name' => $this->faker->name(),
            'arrival_date' => now()->toDateString(),
            'departure_date' => now()->addDays(3)->toDateString(),
            'status' => 'CONFIRMED',
        ]);
    }

    public function test_successful_check_in(): void
    {
        $this->mockPmsApi(fn (MockInterface $mock) =>
            $mock->expects('checkInGuest')->with($this->reservation->pms_reservation_id)
        );

        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, $this->reservation->id)
        );

        $response->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $this->reservation->id,
            'status' => 'CHECKEDIN',
        ]);
    }

    public function test_check_in_returns_422_on_pms_error(): void
    {
        $errorMessage = 'Reservation cannot be checked in.';

        $this->mockPmsApi(fn (MockInterface $mock) =>
            $mock->expects('checkInGuest')
                ->with($this->reservation->pms_reservation_id)
                ->andThrow(new Exception($errorMessage))
        );

        $response = $this->postJson(
            sprintf('/api/hotels/%s/reservations/%s/check-in', $this->hotel->uuid, $this->reservation->id)
        );

        $response->assertUnprocessable();
        $response->assertJsonPath('error', $errorMessage);

        $this->assertDatabaseHas('reservations', [
            'id' => $this->reservation->id,
            'status' => 'CONFIRMED', // Status should remain unchanged
        ]);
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

    private function mockPmsApi(Closure $apiMockClosure): void
    {
        $pmsApi = $this->mock(PmsApi::class, $apiMockClosure);

        $this->mock(PmsApiFactory::class, fn (MockInterface $mock) =>
            $mock->expects('make')->andReturn($pmsApi)
        );
    }
}
