<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Order\Domain\Repository\GenericRepositoryInterface;
use App\Order\Infrastructure\Orm\Entity\Order;
use App\Order\Infrastructure\Orm\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Twig\Environment;

function describeOrder(Order $order, OrderRepository $repository): void
{
    \time();
}

final class OrderStory
{
    public function build(Order $order, OrderRepository $repository): Order
    {
        $closure = static function (Order $order, OrderRepository $repository): void {
        };
        $arrow = static fn (OrderRepository $repository): Order => new Order();

        new class {
            public function build(Order $order, OrderRepository $repository): Order
            {
                new \DateTimeImmutable();

                return new Order();
            }
        };

        return $order;
    }

    public function render(Environment $twig, Order $order): void
    {
        $twig->render('order.html.twig', ['order' => $order]);
    }
}

#[AsMessageHandler]
final class FlushingHandler
{
    public function __invoke(\ArrayObject $message, EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

final class InMemoryOrderRepository implements GenericRepositoryInterface
{
    public function create(EntityManagerInterface $entityManager): void
    {
        $entityManager->persist(new \stdClass());
    }

    public function save(): void
    {
    }
}

class TestEntity
{
    #[ORM\Column(type: 'string')]
    public string $literal = '';

    #[ORM\Column]
    public ?\DateTime $inferred = null;
}

namespace App\Tests\Order\Infrastructure\Mailer;

use App\Order\Infrastructure\Orm\Entity\Order;

final class OrderMailerTest
{
    /** @return array<string, mixed> */
    public function context(Order $order): array
    {
        return ['order' => $order];
    }
}
