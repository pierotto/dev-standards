<?php

declare(strict_types=1);

namespace App\Order\Application\UseCase;

use App\Order\Application\Clock\ClockInterface;

final class PropertyNameUseCase
{
    public function __construct(
        private ClockInterface $clock,
        private ClockInterface $orderClock,
        private ClockInterface $time, // error
        private \DateTimeImmutable $since,
        private string $anything,
    ) {
    }
}
