<?php

declare(strict_types=1);

namespace App\Order\Domain\Exception;

final class OrderClosedException extends \RuntimeException
{
}

namespace App\Order\Application\UseCase;

use App\Order\Domain\Exception\OrderClosedException;

final class GenericExceptionUseCase
{
    public function execute(bool $closed): void
    {
        if ($closed) {
            throw new OrderClosedException();
        }

        throw new \LogicException('No.'); // error
    }
}

namespace App\Order\Infrastructure\Client;

final class ApiClient
{
    public function call(): void
    {
        throw new \RuntimeException('Down.');
    }
}
