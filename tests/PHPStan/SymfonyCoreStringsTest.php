<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Pierotto\DevStandards\PHPStan\ClassUseFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Pierotto\DevStandards\PHPStan\Rules\Text\NoSymfonyStringOutsideStringsRule;

/**
 * @extends RuleTestCase<NoSymfonyStringOutsideStringsRule>
 */
final class SymfonyCoreStringsTest extends RuleTestCase
{
    public function testAllowsOnlyStringsInSymfonyCore(): void
    {
        $file = __DIR__ . '/Fixture/SymfonyCoreStrings.php';

        $reported = [];
        foreach ($this->gatherAnalyserErrors([$file]) as $error) {
            $reported[] = $error->getLine();
        }

        self::assertSame(FixtureFile::markedLines($file, 'error'), $reported);
    }

    protected function getRule(): Rule
    {
        return new NoSymfonyStringOutsideStringsRule(new CodeLayout('Pierotto\SymfonyCore'), new ClassUseFinder());
    }
}
