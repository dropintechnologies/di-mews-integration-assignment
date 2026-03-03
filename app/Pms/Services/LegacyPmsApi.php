<?php

namespace App\Pms\Services;

use App\Pms\Contracts\PmsApi;
use Exception;

class LegacyPmsApi implements PmsApi
{
    public function fetchReservation(string $reservationId): array
    {
        $today = now()->toDateString();

        $reservations = [
            'RES-001' => [
                'id' => 'RES-001',
                'guest_name' => 'John Doe',
                'room_id' => 'RM-101',
                'status' => 'RESERVED',
                'check_in' => $today,
                'check_out' => now()->addDays(3)->toDateString(),
            ],
            'RES-002' => [
                'id' => 'RES-002',
                'guest_name' => 'Jane Smith',
                'room_id' => 'RM-102',
                'status' => 'CHECKEDIN',
                'check_in' => now()->subDay()->toDateString(),
                'check_out' => now()->addDays(2)->toDateString(),
            ],
            'RES-003' => [
                'id' => 'RES-003',
                'guest_name' => 'Bob Wilson',
                'room_id' => 'RM-103',
                'status' => 'RESERVED',
                'check_in' => $today,
                'check_out' => now()->addDays(4)->toDateString(),
            ],
        ];

        return $reservations[$reservationId]
            ?? throw new Exception("Reservation not found: {$reservationId}");
    }

    public function getRoom(string $roomId): array
    {
        $rooms = [
            'RM-101' => [
                'id' => 'RM-101',
                'number' => '101',
                'status' => 'inspected',
            ],
            'RM-102' => [
                'id' => 'RM-102',
                'number' => '102',
                'status' => 'inspected',
            ],
            'RM-103' => [
                'id' => 'RM-103',
                'number' => '103',
                'status' => 'dirty',
            ],
        ];

        return $rooms[$roomId]
            ?? throw new Exception("Room not found: {$roomId}");
    }

    public function checkInGuest(string $reservationId): array
    {
        $reservation = $this->fetchReservation($reservationId);
        if ($reservation['status'] !== 'RESERVED') {
            throw new Exception('Reservation is not in a valid state for check-in.');
        }

        $room = $this->getRoom($reservation['room_id']);
        if ($room['status'] !== 'inspected') {
            throw new Exception('Room is not ready for check-in.');
        }

        return [
            'id' => $reservationId,
            'status' => 'CHECKEDIN',
            'checked_in_at' => now()->toIso8601String(),
        ];
    }
}
