<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing\Fixture\ParaTest;

use PHPUnit\Framework\TestCase;

final class DeprecatedCall extends TestCase
{
    public function testTriggersADeprecation(): void
    {
        @\trigger_error('Deprecated in a library.', \E_USER_DEPRECATED);

        self::assertTrue(true); // @phpstan-ignore staticMethod.alreadyNarrowedType
    }
}
