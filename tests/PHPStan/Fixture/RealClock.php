<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Security;

final class TicketEncoder
{
    public function expiry(): int
    {
        return \time();
    }
}

namespace App\Tests\Order;

use App\Order\Infrastructure\Orm\Entity\Order;

final class OrderTest
{
    public function testNow(): void
    {
        new \DateTimeImmutable();
        new Order();
    }
}
