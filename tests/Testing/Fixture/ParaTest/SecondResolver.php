<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing\Fixture\ParaTest;

use PHPUnit\Runner\IssueTriggerResolver\Resolution;
use PHPUnit\Runner\IssueTriggerResolver\Resolver;

final class SecondResolver implements Resolver
{
    public function resolve(array $trace, string $message): Resolution
    {
        return new Resolution(__FILE__, __FILE__);
    }
}
