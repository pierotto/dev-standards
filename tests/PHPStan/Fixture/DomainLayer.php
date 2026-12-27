<?php

declare(strict_types=1);

namespace App\Order\Domain;

use App\Order\Application\Dto\OrderInput; // error
use App\Order\Application\UseCase\{CreateOrder, DeleteOrder}; // error error
use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Orm\Entity\Order; // error
use App\Order\Infrastructure\Orm\Entity\OrderItem; // error
use App\Order\Infrastructure as OuterLayer;
use App\Order\Infrastructure\Storage;
use App\Model\Application;
use App\Model\Infrastructure;
use App\Order\OrderKernel;
use Doctrine\Common\Collections\Collection;

use function App\Order\Infrastructure\describe; // error

final class DomainLayer
{
    /**
     * An import counts even when only a PHPDoc needs it, a full name in a comment does not.
     *
     * @param Collection<int, OrderItem> $items
     *
     * @see \App\Order\Infrastructure\Orm\Repository\OrderRepository
     */
    public function read(OrderDto $dto, Order $order, OrderKernel $kernel, Collection $items): void
    {
        describe();
        Application::class;
        Infrastructure::class;
        OuterLayer\Queue\OrderQueue::class; // error
        OuterLayer\Queue\OrderQueue::class;
        Storage\OrderStorage::class; // error
        new CreateOrder();
        Order::class;
        \App\Order\Infrastructure\Mailer\OrderMailer::class; // error
        \App\Order\Infrastructure\Mailer\OrderMailer::class;
    }
}

namespace App\Domain\Order;

use App\Application\Order\OrderFacade; // error
use App\Domain\Payment\Payment;
use App\Tests\Order\Application\OrderStub;
use Vendor\Infrastructure\Storage;

final class LayerFirst
{
    public function read(OrderFacade $facade, Payment $payment, Storage $storage): void
    {
    }
}

namespace App\Order\Infrastructure\Domain;

use App\Order\Application\UseCase\CreateOrder;

final class DomainInInfrastructure
{
    public function read(CreateOrder $useCase): void
    {
    }
}

namespace App\Legacy;

use App\Order\Infrastructure\Orm\Entity\Order;

final class WithoutLayer
{
    public function read(Order $order): void
    {
    }
}

namespace App\Tests\Order\Domain;

use App\Order\Infrastructure\Orm\Entity\Order;

final class DomainLayerTest
{
    public function read(Order $order): void
    {
    }
}
