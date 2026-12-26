<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Mailer;

use App\Order\Domain\Dto\OrderDto;
use App\Order\Infrastructure\Http\View\OrderPage;
use App\Order\Infrastructure\Orm\Entity\Order;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use Twig\Environment;

final class OrderContextFactory
{
    /** @return array<string, mixed> */
    public function create(Order $order, OrderDto $dto, OrderPage $page): array
    {
        $context = ['order' => $order]; // error

        return ['order' => $dto, 'page' => $page, 'count' => \count($context)];
    }
}

final class OrderMailer
{
    public function log(LoggerInterface $logger, ?LoggerInterface $optionalLogger, NullLogger $nullLogger, AuditLogger $auditLogger, InheritingLogger $inheritingLogger, \Throwable $exception, Order $order): void
    {
        $logger->error('Mail was not sent', ['exception' => $exception]);
        $logger->error('Mail was not sent', ['mail' => ['order' => $order, 'errors' => [$exception]]]);
        $logger->error(context: ['exception' => $exception], message: 'Mail was not sent');
        $logger->log(LogLevel::ERROR, 'Mail was not sent', ['exception' => $exception]);
        $optionalLogger?->error('Mail was not sent', ['exception' => $exception]);
        $nullLogger->error('Mail was not sent', ['exception' => $exception]);
        $auditLogger->error('Mail was not sent', ['exception' => $exception]);
        $inheritingLogger->error('Mail was not sent', ['exception' => $exception]);
    }

    public function send(LoggerInterface $logger, AuditLogger $auditLogger, Environment $twig, \Closure $render, string $method, \Throwable $exception, Order $order): void
    {
        $context = ['exception' => $exception]; // error
        $logger->error('Mail was not sent', $context);
        $logger->info('Mail was sent', ['html' => $twig->render('order.html.twig', ['order' => $order])]); // error
        $logger->info('Mail was sent', ['count' => \count(['order' => $order])]); // error
        $logger->info('Mail was sent', ['payload' => new OrderPayload(['order' => $order])]); // error
        $logger->info($twig->render('order.html.twig', ['order' => $order]), ['exception' => $exception]); // error
        $twig->render('order.html.twig', ['order' => $order]); // error
        $auditLogger->export(['order' => $order]); // error
        $logger->info('Mail was sent', ['html' => $render(['order' => $order])]); // error
        $logger->info('Mail was sent', ['html' => $twig->{$method}('order.html.twig', ['order' => $order])]); // error
        $logger->info('Mail was sent', ['html' => (static function () use ($twig, $order): string {
            $context = ['order' => $order]; // error

            return $twig->render('order.html.twig', $context);
        })()]);
    }
}

final class AuditLogger extends AbstractLogger
{
    /** @param array<mixed> $context */
    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
    }

    /** @param array<string, mixed> $data */
    public function export(array $data): void
    {
    }
}

abstract class PlainLogger
{
    /** @param array<mixed> $context */
    public function error(string|\Stringable $message, array $context = []): void
    {
    }
}

abstract class InheritingLogger extends PlainLogger implements LoggerInterface
{
}

final readonly class OrderPayload
{
    /** @param array<string, mixed> $data */
    public function __construct(public array $data)
    {
    }
}
