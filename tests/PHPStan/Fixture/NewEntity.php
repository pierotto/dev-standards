<?php

declare(strict_types=1);

namespace App\Order\Application\UseCase;

use App\Order\Infrastructure\Orm\Entity\NotMapped;
use App\Order\Infrastructure\Orm\Entity\Order;
use App\Order\Infrastructure\Orm\Entity\OrderPrice;

final class NewEntityUseCase
{
    public function execute(): Order
    {
        new NotMapped();
        new OrderPrice();

        return new Order(); // error
    }
}

final class NewEntityRepository
{
    public function create(): Order
    {
        return new Order();
    }
}
