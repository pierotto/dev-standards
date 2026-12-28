<?php

declare(strict_types=1);

namespace App\Order\Application\Import;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

final class OrderImporter
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function import(ManagerRegistry $registry, ?EntityManagerInterface $optional, OutputBuffer $buffer): void
    {
        $this->entityManager->persist(new \stdClass());
        $this->entityManager->remove(new \stdClass());
        $this->entityManager->flush(); // error
        $this->entityManager->FLUSH(); // error
        $registry->getManager()->flush(); // error
        $optional?->flush(); // error
        $buffer->flush();

        $save = function (): void {
            $this->entityManager->flush(); // error
        };

        new class {
            public function save(EntityManagerInterface $entityManager): void
            {
                $entityManager->flush(); // error
            }
        };
    }
}

final class OutputBuffer
{
    public function flush(): void
    {
    }
}

trait SavesChanges
{
    private function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }
}

trait SavesTestChanges
{
    private function saveInTest(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

namespace App\Order\Application\UseCase\Order;

use App\Order\Application\Import\SavesChanges;
use Doctrine\ORM\EntityManagerInterface;

final class CreateOrder
{
    use SavesChanges;

    public function execute(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();

        new class {
            public function save(EntityManagerInterface $entityManager): void
            {
                $entityManager->flush();
            }
        };
    }
}

namespace App\Order\Application\Transaction;

use Doctrine\ORM\EntityManagerInterface;

final class OrderTransaction
{
    public function run(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

namespace App\Application\Order\UseCase;

use Doctrine\ORM\EntityManagerInterface;

final class LayerFirst
{
    public function execute(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

namespace App\Order\Infrastructure\UseCase;

use Doctrine\ORM\EntityManagerInterface;

final class OrderCommand
{
    public function execute(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }
}

namespace App\Order\Domain;

use Doctrine\ORM\EntityManagerInterface;

function save(EntityManagerInterface $entityManager): void
{
    $entityManager->flush(); // error
}

namespace App\Legacy;

use Doctrine\ORM\EntityManagerInterface;

final class WithoutLayer
{
    public function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

namespace App\Tests\Order\Application;

use App\Order\Application\Import\SavesTestChanges;
use Doctrine\ORM\EntityManagerInterface;

final class FlushTest
{
    use SavesTestChanges;

    public function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

namespace App\Order\Infrastructure\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

#[AsDoctrineListener(event: 'postFlush')]
final class HistoryListener
{
    use SavesHistory;

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function onFlush(): void
    {
        $this->entityManager->flush(); // error
    }

    public function preFlush(): void
    {
        $this->entityManager->flush(); // error
    }

    public function prePersist(): void
    {
        $this->entityManager->flush(); // error
    }

    public function preUpdate(): void
    {
        $this->entityManager->flush(); // error
    }

    public function preRemove(): void
    {
        $this->entityManager->flush(); // error
    }

    public function postPersist(): void
    {
        $this->entityManager->flush(); // error
    }

    public function postUpdate(): void
    {
        $this->entityManager->flush(); // error
    }

    public function POSTREMOVE(): void
    {
        $save = function (): void {
            $this->entityManager->flush(); // error
        };
        $save();
    }

    public function postFlush(): void
    {
        $this->entityManager->flush();
        $this->saveHistory();
    }

    private function saveHistory(): void
    {
        $this->entityManager->flush();
    }
}

trait SavesHistory
{
    private function saveFromTrait(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

#[AsEntityListener(event: 'postUpdate', entity: \stdClass::class)]
final class OrderEntityListener
{
    public function postUpdate(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }

    public function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

class DoctrineSubscriber implements EventSubscriber
{
    public function getSubscribedEvents(): array
    {
        return ['onFlush', 'postFlush'];
    }

    public function onFlush(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }

    public function postFlush(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

final class InheritedDoctrineSubscriber extends DoctrineSubscriber
{
    public function onFlush(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }

    public function postFlush(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

#[AsEventListener]
final class ClassListener
{
    public function __invoke(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

final class MethodListener
{
    #[AsEventListener]
    public function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

#[\Attribute(\Attribute::TARGET_METHOD)]
final class AsOrderListener extends AsEventListener
{
}

final class CustomAttributeListener
{
    #[AsOrderListener]
    public function save(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

abstract class SymfonySubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['order.updating' => 'preUpdate'];
    }
}

final class InheritedSymfonySubscriber extends SymfonySubscriber
{
    public function preUpdate(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush();
    }
}

final class OrderListener
{
    public function postFlush(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }
}

namespace App\Order\Application\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class ApplicationListener
{
    public function __invoke(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }
}
