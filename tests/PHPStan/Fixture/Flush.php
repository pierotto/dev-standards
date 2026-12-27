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
