<?php

namespace App\Pms\Contracts;

interface PmsApi
{
    public function checkInGuest(string $reservationId): array;
}
