<?php

declare(strict_types=1);

namespace App\Order\Application\Guard;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\{AccessDeniedHttpException, NotFoundHttpException}; // error error
use Symfony\Component\HttpKernel\Exception as HttpKernelException;
use Symfony\Component\HttpKernel\KernelInterface;

final class OrderGuard
{
    public function check(UploadedFile $file, KernelInterface $kernel): void
    {
        try {
            throw new AccessDeniedHttpException();
        } catch (FileException|NotFoundHttpException) {
        }

        throw new AccessDeniedHttpException();
    }

    public function conflict(): HttpKernelException\ConflictHttpException // error
    {
        return new \Symfony\Component\HttpKernel\Exception\ConflictHttpException();
    }
}

namespace App\Order\Domain\Exception;

final class OrderNotFoundException extends \Symfony\Component\HttpKernel\Exception\NotFoundHttpException // error
{
}

namespace App\Order\Application\MessageHandler;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class FindOrder
{
    public function __invoke(\ArrayObject $message): void
    {
        throw new NotFoundHttpException();
    }
}

namespace App\Order\Infrastructure\Api;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OrderProvider
{
    public function provide(): void
    {
        throw new NotFoundHttpException();
    }
}

namespace App\Legacy;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class LegacyGuard
{
    public function check(): void
    {
        throw new NotFoundHttpException();
    }
}

namespace App\Tests\Order\Application;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OrderGuardTest
{
    public function check(): void
    {
        throw new NotFoundHttpException();
    }
}
