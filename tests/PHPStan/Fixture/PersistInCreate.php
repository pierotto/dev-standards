<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Orm\Repository;

use Doctrine\ORM\EntityManagerInterface;

final class PersistInCreateRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function create(): \stdClass
    {
        $entity = new \stdClass();
        $this->entityManager->persist($entity); // error

        return $entity;
    }

    public function import(\stdClass $entity): void
    {
        $this->entityManager->persist($entity);
    }
}
