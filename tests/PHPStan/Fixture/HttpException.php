<?php

declare(strict_types=1);

namespace App\Order\Application\MessageHandler;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class HttpExceptionHandler
{
    public function handle(\Exception $exception, Translator $translator): void
    {
        new NotFoundHttpException('Order not found.'); // error
        new NotFoundHttpException($exception->getMessage()); // error
        new NotFoundHttpException($translator->trans('order.not_found'));
        new NotFoundHttpException();
        new HttpException(404, 'Order not found.'); // error
        new TooManyRequestsHttpException(60, $translator->trans('slow_down'));
    }
}

final class Translator
{
    public function trans(string $key): string
    {
        return $key;
    }
}
