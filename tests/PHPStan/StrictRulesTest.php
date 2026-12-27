<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class StrictRulesTest extends PHPStanTestCase
{
    private const string CONFIG = __DIR__ . '/../../src/PHPStan/strict-rules.php';

    public function testStrictRulesAreOnExceptThoseAboutStyle(): void
    {
        $rules = self::getContainer()->getParameter('strictRules');

        self::assertIsArray($rules);
        self::assertTrue($rules['allRules']);
        self::assertEqualsCanonicalizing(
            ['disallowedEmpty', 'disallowedShortTernary', 'strictArrayFilter'],
            \array_keys($rules, false, true),
        );
    }

    public function testIncludesStrictRulesWithoutInstaller(): void
    {
        self::assertSame(
            ['includes' => [\dirname(__DIR__, 2) . '/vendor/phpstan/phpstan-strict-rules/rules.neon']],
            require self::CONFIG,
        );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLeavesStrictRulesToInstaller(): void
    {
        require __DIR__ . '/generated-config.php';

        self::assertSame([], require self::CONFIG);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../extension.neon'];
    }
}
