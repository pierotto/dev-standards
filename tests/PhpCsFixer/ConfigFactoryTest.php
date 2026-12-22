<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PhpCsFixer;

use PhpCsFixer\Finder;
use PHPUnit\Framework\TestCase;
use Pierotto\DevStandards\PhpCsFixer\ConfigFactory;

final class ConfigFactoryTest extends TestCase
{
    public function testUsesTheFinderAndAllowsRiskyRules(): void
    {
        $finder = new Finder();
        $config = ConfigFactory::create($finder);

        self::assertSame($finder, $config->getFinder());
        self::assertTrue($config->getRiskyAllowed());
        self::assertTrue($config->getRules()['declare_strict_types']);
    }

    public function testOverrideReplacesOnlyItsRule(): void
    {
        $shared = ConfigFactory::create(new Finder())->getRules();
        $overridden = ConfigFactory::create(new Finder(), ['strict_param' => false])->getRules();

        self::assertFalse($overridden['strict_param']);
        self::assertSame([...$shared, 'strict_param' => false], $overridden);
    }
}
