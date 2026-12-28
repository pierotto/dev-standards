<?php

declare(strict_types=1);

namespace App\Order\Application\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CreateOrder
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(\ArrayObject $message): void
    {
        $this->entityManager->flush(); // error
    }
}

final class MethodHandler
{
    #[AsMessageHandler]
    public function handle(EntityManagerInterface $entityManager): void
    {
        $entityManager->persist(new \stdClass()); // error
    }
}

final class WebhookHandler
{
    public function handle(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // outside
    }
}

namespace App\Order\Infrastructure\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
#[AsEventListener]
final class ListeningHandler
{
    public function __invoke(EntityManagerInterface $entityManager): void
    {
        $entityManager->flush(); // error
    }
}
