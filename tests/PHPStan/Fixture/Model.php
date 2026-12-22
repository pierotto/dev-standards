<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Orm\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Order
{
    public function createItem(): OrderItem
    {
        return new OrderItem();
    }
}

#[ORM\Entity]
class OrderItem
{
}

class NotMapped
{
}

#[ORM\Embeddable]
class OrderPrice
{
}

namespace App\Order\Domain\Dto;

final readonly class OrderDto
{
    public function __construct(public string $number = '')
    {
    }
}

namespace App\Order\Infrastructure\Http\View;

final readonly class OrderPage
{
    public function __construct(public string $title = '')
    {
    }
}

namespace App\Order\Domain\Repository;

interface GenericRepositoryInterface
{
}

namespace App\Order\Application\Clock;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
