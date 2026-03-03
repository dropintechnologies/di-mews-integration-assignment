<?php

namespace App\Pms\Services;

use App\Pms\Contracts\PmsApi;
use Exception;
use Illuminate\Support\Facades\Http;
use \Illuminate\Http\Client\Response;

class MewsPmsApi implements PmsApi
{
    private const BASE_URL = 'https://api.mews-demo.com/api/connector/v1';

    private function fetchReservation(string $reservationId): array
    {
        $response = $this->makePost('/reservations/getAll/2023-06-06', [
            'ReservationIds' => [$reservationId],
        ]);

        $reservations = $response->json('Reservations');

        if (empty($reservations)) {
            throw new Exception("Reservation not found: {$reservationId}");
        }

        return $reservations[0];
    }

    private function getRoom(string $roomId): array
    {
        $response = $this->makePost('/resources/getAll', [
            'ResourceIds' => [$roomId],
        ]);

        $resources = $response->json('Resources');

        if (empty($resources)) {
            throw new Exception("Room not found: {$roomId}");
        }

        return $resources[0];
    }

    private function startReservation(string $reservationId): void
    {
        $this->makePost('/reservations/start', ['ReservationId' => $reservationId]);
    }

    public function checkInGuest(string $reservationId): array
    {
        $reservation = $this->fetchReservation($reservationId);
        $reservationState = $reservation['State'];

        if ($reservationState !== 'Confirmed') {
            throw new Exception("Reservation is in state '$reservationState' and is therefore not in a valid state to check-in.");
        }

        $room = $this->getRoom($reservation['AssignedResourceId']);
        $roomState = $room['State'];

        if (! in_array($roomState, ['Inspected', 'Clean'])) {
            
            throw new Exception("Room is in state '$roomState' and is therefore not in a valid state to check-in.");
        }

        $this->startReservation($reservationId);

        return [
            'id' => $reservationId,
            'status' => 'CHECKEDIN',
            'checked_in_at' => now()->toIso8601String(),
        ];
    }

    private function makePost(string $path, array $payload): Response
    {
        $credentials = [
            'ClientToken' => config('services.mews.client_token', ''),
            'AccessToken' => config('services.mews.access_token', ''),
            'Client'      => config('services.mews.client', 'Drop.in 1.0.0'),
        ];

        $response = Http::post(self::BASE_URL.$path, array_merge($credentials, $payload));

        if (! $response->successful()) {
            throw new Exception('Mews API request failed: '.$response->body());
        }

        return $response;
    }
}
