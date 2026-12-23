<?php

declare(strict_types=1);

namespace App\Order\Application\UseCase;

use Doctrine\ORM\EntityManagerInterface;

final class QueryUseCase
{
    public function execute(EntityManagerInterface $entityManager, UnrelatedRegistry $registry): void
    {
        $entityManager->createQuery('SELECT 1'); // error
        $entityManager->createQueryBuilder(); // error
        $entityManager->getRepository(\stdClass::class); // error
        $registry->getRepository();
        $registry->createQueryBuilder();
    }
}

final class UnrelatedRegistry
{
    public function getRepository(): void
    {
    }

    public function createQueryBuilder(): void
    {
    }
}

final class QueryRepository
{
    public function find(EntityManagerInterface $entityManager): void
    {
        $entityManager->createQueryBuilder();
    }
}
