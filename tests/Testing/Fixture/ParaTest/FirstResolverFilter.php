<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing\Fixture\ParaTest;

use PHPUnit\Event\Code\IssueTrigger\IssueTrigger;
use PHPUnit\Runner\DeprecationFilter;

final class FirstResolverFilter implements DeprecationFilter
{
    public function ignores(string $message, string $file, int $line, IssueTrigger $trigger): bool
    {
        return 'Deprecated in a library.' === $message && 1 === $trigger->callerLine();
    }
}
