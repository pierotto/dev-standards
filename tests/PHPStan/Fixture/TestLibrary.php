<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Foundry;

use App\Order\Infrastructure\Orm\Entity\Order;
use Faker\Generator; // error
use PHPUnit\Framework\{Assert, TestCase}; // error error
use Zenstruck\Foundry\Persistence\PersistentObjectFactory; // error
use Zenstruck\Foundry; // the usage below is reported

final class OrderFactory
{
    /** @param PersistentObjectFactory<Order> $factory */
    public function create(PersistentObjectFactory $factory, Generator $faker): void
    {
        Assert::assertNotNull($factory);
        \Symfony\Bundle\FrameworkBundle\Test\KernelTestCase::class; // error
        \Symfony\Bundle\FrameworkBundle\Test\KernelTestCase::class;
        TestCase::class;
        Foundry\Story::class; // error
    }
}

namespace App\Order\Domain\Factory;

use App\Faker\OrderNumber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class OrderFactory
{
    public function create(OrderNumber $number, AbstractController $controller): void
    {
    }
}

namespace App\Tests\Factory;

use PHPUnit\Framework\Assert;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

final class OrderFactory
{
    public function create(PersistentObjectFactory $factory): void
    {
        Assert::assertNotNull($factory);
    }
}

namespace Vendor;

use PHPUnit\Framework\Assert;

final class VendorAssertion
{
    public function check(): void
    {
        Assert::assertTrue(true);
    }
}
