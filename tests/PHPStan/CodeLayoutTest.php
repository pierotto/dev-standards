<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\DevStandards\PHPStan\CodeLayout;

final class CodeLayoutTest extends TestCase
{
    #[DataProvider('classes')]
    public function testRecognisesDomainAndApplication(string $class, bool $expected): void
    {
        self::assertSame($expected, (new CodeLayout('App'))->isDomainOrApplication($class));
    }

    /**
     * @return iterable<array{string, bool}>
     */
    public static function classes(): iterable
    {
        yield ['App\Order\Domain\Order', true];
        yield ['App\Shop\Order\Application\UseCase\CreateOrder', true];
        yield ['App\Domain\Order\Order', true];
        yield ['App\Infrastructure\Order\Domain\Mapping', false];
        yield ['App\Order\Infrastructure\Orm\Entity\Order', false];
        yield ['App\Entity\Order', false];
        yield ['App\Tests\Order\Domain\OrderTest', false];
        yield ['App\Order\DomainName', false];
        yield ['App\Model\Domain', false];
        yield ['Vendor\Order\Domain\Order', false];
        yield ['Application\Order\Domain\Order', false];
    }

    #[DataProvider('applicationFolders')]
    public function testRecognisesFolderInApplication(string $namespace, bool $expected): void
    {
        self::assertSame($expected, (new CodeLayout('App'))->isInApplicationFolder($namespace, 'UseCase', 'Transaction'));
    }

    /**
     * @return iterable<array{string, bool}>
     */
    public static function applicationFolders(): iterable
    {
        yield ['App\Order\Application\UseCase\\', true];
        yield ['App\Order\Application\Transaction\Import\\', true];
        yield ['App\Application\Order\UseCase\\', true];
        yield ['App\Order\Application\UseCaseHelper\\', false];
        yield ['App\Order\Domain\Application\UseCase\\', false];
        yield ['App\Order\Infrastructure\UseCase\\', false];
        yield ['App\Tests\Order\Application\UseCase\\', false];
    }
}
