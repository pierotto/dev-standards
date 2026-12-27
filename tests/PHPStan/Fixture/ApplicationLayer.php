<?php

declare(strict_types=1);

namespace App\Order\Application\UseCase;

use App\Order\Application\Dto\OrderInput;
use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Orm\Entity\Order; // error
use App\Order\Infrastructure\Storage\OrderStorage; // error

final class ApplicationLayer
{
    /**
     * @param list<OrderStorage> $storages
     */
    public function read(OrderDto $dto, OrderInput $input, Order $order, array $storages): void
    {
        new Order();
        \App\Order\Infrastructure\Mailer\OrderMailer::class; // error

        new class {
            public function build(\App\Order\Infrastructure\Mailer\OrderLetter $letter): void // error
            {
            }
        };
    }
}

namespace App\Order\Application\MessageHandler;

use App\Order\Infrastructure\Storage\OrderStorage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class StoreOrder
{
    public function __invoke(\ArrayObject $message, OrderStorage $storage): void
    {
    }
}

namespace App\Order\Application\MessageHandler\Method;

use App\Order\Infrastructure\Storage\OrderStorage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final class StoreOrder
{
    #[AsMessageHandler]
    public function store(\ArrayObject $message, OrderStorage $storage): void
    {
    }
}

namespace App\Order\Application\MessageHandler\Helper;

use App\Order\Infrastructure\Storage\OrderStorage; // error

final class OrderHandler
{
    public function handle(OrderStorage $storage): void
    {
    }
}

namespace App\Order\Application\Fetcher\Page;

use App\Order\Infrastructure\Http\View\OrderPage;

final class OrderPageFetcher
{
    public function fetch(): OrderPage
    {
        return new OrderPage();
    }
}

namespace App\Application\Order\Mapper;

use App\Infrastructure\Order\OrderView;

final class OrderViewMapper
{
    public function map(OrderView $view): void
    {
    }
}

namespace App\Order\Application\FetcherCache;

use App\Order\Infrastructure\Storage\OrderStorage; // error

final class OrderCache
{
    public function read(OrderStorage $storage): void
    {
    }
}

namespace App\Order\Infrastructure\Mapper;

use App\Order\Infrastructure\Storage\OrderStorage;

final class StorageMapper
{
    public function map(OrderStorage $storage): void
    {
    }
}

namespace App\Legacy;

use App\Order\Infrastructure\Storage\OrderStorage;

final class LegacyStorage
{
    public function read(OrderStorage $storage): void
    {
    }
}

namespace App\Tests\Order\Application;

use App\Order\Infrastructure\Storage\OrderStorage;

final class ApplicationLayerTest
{
    public function read(OrderStorage $storage): void
    {
    }
}
