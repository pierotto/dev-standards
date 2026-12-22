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

    public function nested(): void
    {
        $closure = static function (Order $order): void { // entity
        };
        $arrow = static fn (OrderRepository $repository): int => 1; // repository

        new class {
            public function build(OrderRepository $repository): ?Order // entity repository
            {
                return null;
            }
        };
    }
}

function describeOrder(Order $order, OrderRepository $repository): void // entity repository
{
}

namespace App\TestsReport;

use App\Order\Infrastructure\Orm\Entity\Order;
use App\Order\Infrastructure\Orm\Repository\OrderRepository;

final class ReportBuilder
{
    public function build(OrderRepository $repository): ?Order // entity repository
    {
        return null;
    }
}
