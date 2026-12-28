<?php

declare(strict_types=1);

namespace App\Invoice\Application\UseCase;

final class PublishInvoice
{
    public function __invoke(int $id): void
    {
    }

    public function publish(int $id): void
    {
    }
}

interface InvoiceNumberGeneratorInterface
{
    public function __invoke(): string;
}

final class InvokingUseCase
{
    /**
     * @param \Closure(int): void $onPublished
     * @param callable(int): void $onFailed
     */
    public function __construct(
        private readonly PublishInvoice $publishInvoice,
        private readonly InvoiceNumberGeneratorInterface $invoiceNumberGenerator,
        private readonly \Acme\Library\InvokableFactory $factory,
        private readonly \Closure $onPublished,
        private $onFailed,
        private readonly ?PublishInvoice $optional = null,
    ) {
    }

    public function execute(int $id): void
    {
        ($this->publishInvoice)($id); // error
        $this->publishInvoice->__invoke($id); // error
        ($this->invoiceNumberGenerator)(); // error
        $this->optional?->__invoke($id); // error

        $publish = $this->publishInvoice;
        $publish($id); // error

        $this->publishInvoice->publish($id);
        ($this->factory)();
        $this->factory->__invoke();
        ($this->onPublished)($id);
        $this->onPublished->__invoke($id);
        ($this->onFailed)($id);
        \array_map($this->publishInvoice, [$id]);
        \strlen('text');
    }
}

#[\Symfony\Component\Messenger\Attribute\AsMessageHandler]
final class PublishInvoiceHandler
{
    public function __invoke(PublishInvoice $publishInvoice, int $id): void
    {
        $publishInvoice($id); // error

        if ($id > 0) {
            $this->__invoke($publishInvoice, $id - 1);
            $this($publishInvoice, $id - 1);
        }
    }
}

/**
 * @template T of PublishInvoice
 */
final class InvokingTypes
{
    /**
     * @param T $generic
     * @param iterable<PublishInvoice> $list
     */
    public function run(
        PublishInvoice|\Closure $closureOrService,
        PublishInvoice|InvoiceNumberGeneratorInterface $services,
        PublishInvoice $generic,
        iterable $list,
    ): void {
        $closureOrService(1);
        $services(1); // error
        $generic(1); // error

        foreach ($list as $publishInvoice) {
            $publishInvoice(1); // error
        }
    }
}

namespace Acme\Library;

final class InvokableFactory
{
    public function __invoke(): void
    {
    }
}

namespace App\Tests\Invoice;

use App\Invoice\Application\UseCase\PublishInvoice;

final class PublishInvoiceTest
{
    public function testPublishes(PublishInvoice $publishInvoice): void
    {
        $publishInvoice(1);
    }
}
