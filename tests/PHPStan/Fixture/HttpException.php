<?php

declare(strict_types=1);

namespace App\Order\Application\MessageHandler;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class HttpExceptionHandler
{
    public function handle(\Exception $exception, Translator $translator, ConstraintViolationListInterface $violations): void
    {
        new NotFoundHttpException('Order not found.'); // error
        new NotFoundHttpException($exception->getMessage()); // error
        new NotFoundHttpException($translator->trans('order.not_found'));
        new NotFoundHttpException();
        new HttpException(404, 'Order not found.'); // error
        new TooManyRequestsHttpException(60, $translator->trans('slow_down'));

        new TooManyRequestsHttpException(message: $translator->trans('slow_down'), previous: $exception);
        new TooManyRequestsHttpException(message: 'Slow down.', previous: $exception); // error
        new TooManyRequestsHttpException(message: $translator->trans('slow_down'));
        new TooManyRequestsHttpException(message: 'Slow down.'); // error
        new TooManyRequestsHttpException(message: $exception->getMessage()); // error
        new TooManyRequestsHttpException(previous: $exception, message: $translator->trans('slow_down'));
        new TooManyRequestsHttpException(previous: $exception, message: 'Slow down.'); // error
        new TooManyRequestsHttpException(60, message: 'Slow down.'); // error
        new TooManyRequestsHttpException(retryAfter: 60, previous: $exception);
        new NotFoundHttpException(previous: $exception);
        new NotFoundHttpException(previous: $exception, message: 'Order not found.'); // error
        new HttpException(message: $translator->trans('order.not_found'), statusCode: 404);
        new HttpException(message: 'Order not found.', statusCode: 404); // error
        new ServiceUnavailableHttpException(60, message: $translator->trans('unavailable'));
        new ServiceUnavailableHttpException(60, message: 'Unavailable.'); // error

        new InvalidOrderException(new ConstraintViolationList());
        new InvalidOrderException($violations, previous: $exception);
        new InvalidOrderException(previous: $exception, message: $violations);
        new InvalidOrderException('Order is not valid.'); // error
        new InvalidOrderException(message: 'Order is not valid.'); // error
        new InvalidOrderException((string) $violations); // error

        new OrderLockedException('Order is locked.', 7); // error
        new OrderLockedException(reason: 'Order is locked.', orderId: 7); // error
        new OrderLockedException(orderId: 7, reason: 'Order is locked.'); // error
        new OrderLockedException(orderId: 7, reason: $translator->trans('order.locked'));
    }
}

final class InvalidOrderException extends \RuntimeException implements HttpExceptionInterface
{
    public function __construct(ConstraintViolationListInterface|string $message, ?\Throwable $previous = null)
    {
        parent::__construct((string) $message, previous: $previous);
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return [];
    }
}

final class OrderLockedException extends HttpException
{
    public function __construct(string $reason, public readonly int $orderId)
    {
        parent::__construct(423, $reason);
    }
}

final class Translator
{
    public function trans(string $key): string
    {
        return $key;
    }
}
