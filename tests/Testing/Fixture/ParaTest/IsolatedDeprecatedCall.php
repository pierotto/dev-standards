<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing\Fixture\ParaTest;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class IsolatedDeprecatedCall extends TestCase
{
    #[RunInSeparateProcess]
    public function testTriggersADeprecation(): void
    {
        @\trigger_error('Deprecated in the application.', \E_USER_DEPRECATED);

        self::assertTrue(true); // @phpstan-ignore staticMethod.alreadyNarrowedType
    }
}
