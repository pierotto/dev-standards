<?php

declare(strict_types=1);

namespace App\Order\Application\UseCase;

use App\Order\Domain\Dto\OrderDto;

final class InlineFqnUseCase
{
    public function execute(\App\Order\Domain\Dto\OrderDto $dto): void // error
    {
        new \App\Order\Domain\Dto\OrderDto(); // error
        $dto instanceof \App\Order\Domain\Dto\OrderDto; // error
        \App\Order\Domain\Dto\OrderDto::class; // error
        try {
        } catch (\App\Order\Domain\Dto\OrderDto $e) { // error
        }
        new OrderDto();
        new \ArrayObject();
    }
}
