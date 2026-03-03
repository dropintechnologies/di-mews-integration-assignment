<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Pms\PmsApiFactory;
use Exception;
use Illuminate\Http\JsonResponse;

class CheckInController extends Controller
{
    public function __construct(
        private readonly PmsApiFactory $pmsApiFactory
    ) {
    }

    public function checkIn(string $reservationId): JsonResponse
    {
        $hotel = Hotel::current();
        $reservation = $hotel->reservations()->findOrFail($reservationId);

        $pmsApi = $this->pmsApiFactory->make($hotel->pms_provider);

        try {
            $result = $pmsApi->checkInGuest($reservation->pms_reservation_id);
        } catch (Exception $e) {
            // Return validation error
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $reservation->update([
            'status' => 'CHECKEDIN',
        ]);

        return response()->json($result);
    }
}
