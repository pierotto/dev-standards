<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Orm\Repository;

use App\Order\Domain\Repository\GenericRepositoryInterface;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<\stdClass> */
final class WriteMethodsRepository extends EntityRepository
{
    public function save(): void // error
    {
    }

    public function create(): void
    {
    }
}

interface WriteMethodsRepositoryInterface extends GenericRepositoryInterface
{
    public function remove(): void; // error
}

final class SearchIndexRepository
{
    public function remove(): void
    {
    }
}
