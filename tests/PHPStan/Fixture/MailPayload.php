<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Mailer;

use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Http\View\OrderPage;
use App\Order\Infrastructure\Orm\Entity\Order;

final class OrderContextFactory
{
    /** @return array<string, mixed> */
    public function create(Order $order, OrderDto $dto, OrderPage $page): array
    {
        $context = ['order' => $order]; // error

        return ['order' => $dto, 'page' => $page, 'count' => \count($context)];
    }
}
