<?php

declare(strict_types=1);

namespace App\Payment\Application\UseCase;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

interface TransactionInterface
{
    public function run(\Closure $work): mixed;

    public function transactional(\Closure $work): mixed;
}

final readonly class PayInvoiceUseCase
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private TransactionInterface $transaction,
    ) {
    }

    public function execute(): void
    {
        $this->entityManager->wrapInTransaction(static fn (): null => null); // error
        $this->entityManager->beginTransaction(); // error
        $this->entityManager->getConnection()->beginTransaction(); // error
        $this->connection->transactional(static fn (): null => null); // error

        $this->transaction->run(static fn (): null => null);
        $this->transaction->transactional(static fn (): null => null);
        $this->connection->commit();
    }
}

namespace App\Tests\Payment;

use Doctrine\ORM\EntityManagerInterface;

final class PayInvoiceTest
{
    public function testPays(EntityManagerInterface $entityManager): void
    {
        $entityManager->beginTransaction();
    }
}
