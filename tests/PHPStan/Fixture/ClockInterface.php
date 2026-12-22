<?php

declare(strict_types=1);

namespace App\Order\Domain\Clock;

use Psr\Clock\ClockInterface as PsrClockInterface;

interface ClockInterface extends PsrClockInterface
{
    public function today(): \DateTimeImmutable;
}

namespace App\Order\Application\Clock;

use Psr\Clock\ClockInterface as PsrClockInterface;

interface WrappingClockInterface extends PsrClockInterface
{
    public function wrap(PsrClockInterface $clock): self; // error
}

namespace App\Order\Application;

use App\Order\Domain\Clock\ClockInterface;
use Pierotto\SymfonyCore\Domain\Clock\ClockInterface as SharedClockInterface;

final class ClockReader
{
    public function read(ClockInterface $clock, SharedClockInterface $sharedClock): void
    {
        $clock->now();
        $sharedClock->now();
    }
}

namespace App\Order\Application\Sleep;

use Symfony\Component\Clock\ClockInterface as SymfonyClockInterface; // error

interface SleepingClockInterface extends SymfonyClockInterface
{
}
