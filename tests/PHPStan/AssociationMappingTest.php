<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\PHPStan;

use PHPUnit\Framework\TestCase;

/**
 * Ignored errors are applied by the PHPStan command only, a rule test does not see them.
 */
final class AssociationMappingTest extends TestCase
{
    public function testIgnoresOnlyAnInterfaceInPlaceOfItsEntity(): void
    {
        $root = \dirname(__DIR__, 2);
        \exec(\sprintf(
            '%s %s analyse --configuration=%s --no-progress --error-format=raw --memory-limit=1G 2>&1',
            \escapeshellarg(\PHP_BINARY),
            \escapeshellarg($root . '/vendor/bin/phpstan'),
            \escapeshellarg(__DIR__ . '/association-mapping.neon'),
        ), $output);

        $reported = [];
        foreach ($output as $line) {
            if (1 === \preg_match('#AssociationMapping\.php:(\d+):#', $line, $match)) {
                $reported[] = (int) $match[1];
            }
        }

        self::assertSame(
            FixtureFile::markedLines(__DIR__ . '/Fixture/AssociationMapping.php', 'error'),
            $reported,
            \implode("\n", $output),
        );
    }
}
