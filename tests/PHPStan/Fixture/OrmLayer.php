<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Orm\Repository;

class OrderRepository
{
}

namespace App\Order\Application\UseCase;

use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Orm\Entity\Order;
use App\Order\Infrastructure\Orm\Repository\OrderRepository;

final class OrmLayerUseCase
{
    public function entity(?Order $order): void // entity
    {
    }

    public function repository(OrderRepository $repository): void // repository
    {
    }

    public function dto(OrderDto $dto): OrderDto
    {
        return $dto;
    }
}
