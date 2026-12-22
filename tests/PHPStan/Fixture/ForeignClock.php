<?php

declare(strict_types=1);

namespace App\Order\Domain;

use App\Order\Domain\Clock\ClockInterface;
use Carbon\CarbonImmutable; // error
use Carbon\CarbonInterface; // error
use Psr\Clock\ClockInterface as PsrClockInterface; // error
use Symfony\Component\Clock\{Clock, DatePoint}; // error error

use function Symfony\Component\Clock\now; // error

final class ForeignClock
{
    public function __construct(
        private ClockInterface $clock,
        private PsrClockInterface $psrClock,
    ) {
    }

    /** @param list<CarbonInterface> $dates */
    public function read(array $dates): void
    {
        $this->clock->now();
        $this->psrClock->now();
        CarbonImmutable::now();
        new CarbonImmutable();
        Clock::get();
        new DatePoint();
        now();
        \Carbon\Carbon::now(); // error
        \Carbon\Carbon::now();
    }
}

final class CarbonDate extends \Carbon\CarbonPeriod // error
{
}

namespace App\Application\Order;

use Symfony\Component\Clock; // the usage below is reported

final class NamespaceImport
{
    public function read(Clock\ClockInterface $clock): void // error
    {
    }
}

namespace App\Order\Infrastructure\Clock;

use App\Order\Domain\Clock\ClockInterface;
use Carbon\CarbonImmutable; // error
use Psr\Clock\ClockInterface as PsrClockInterface;
use Symfony\Component\Clock\Clock;

final class CarbonClock implements ClockInterface
{
    public function __construct(
        private PsrClockInterface $clock = new Clock(),
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return CarbonImmutable::instance($this->clock->now())->toDateTimeImmutable();
    }
}

namespace App\Tests\Order;

use Carbon\CarbonImmutable;

final class ForeignClockTest
{
    public function testNow(): void
    {
        CarbonImmutable::now();
    }
}

namespace Vendor;

use Carbon\CarbonImmutable;

final class VendorClock
{
    public function read(): void
    {
        CarbonImmutable::now();
    }
}
