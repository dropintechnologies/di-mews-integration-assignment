<?php

namespace App\Pms;

use App\Pms\Contracts\PmsApi;
use App\Pms\Services\LegacyPmsApi;
use App\Pms\Services\MewsPmsApi;
use InvalidArgumentException;

class PmsApiFactory
{
    public function make(string $provider): PmsApi
    {
        return match ($provider) {
            'mews' => new MewsPmsApi,
            'legacy' => new LegacyPmsApi,
            default => throw new InvalidArgumentException("Unsupported PMS provider: {$provider}"),
        };
    }
}
