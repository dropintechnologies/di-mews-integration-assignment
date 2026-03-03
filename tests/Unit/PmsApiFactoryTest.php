<?php

namespace Tests\Unit;

use App\Pms\PmsApiFactory;
use App\Pms\Services\LegacyPmsApi;
use App\Pms\Services\MewsPmsApi;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PmsApiFactoryTest extends TestCase
{
    private PmsApiFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new PmsApiFactory;
    }

    public function test_resolves_legacy_provider(): void
    {
        $this->assertInstanceOf(LegacyPmsApi::class, $this->factory->make('legacy'));
    }

    public function test_resolves_mews_provider(): void
    {
        $this->assertInstanceOf(MewsPmsApi::class, $this->factory->make('mews'));
    }

    public function test_throws_for_unsupported_provider(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported PMS provider: unknown');

        $this->factory->make('unknown');
    }
}
