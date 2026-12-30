<?php

declare(strict_types=1);

use Pierotto\DevStandards\Testing\ParaTestDeprecations;

require \dirname(__DIR__, 4) . '/vendor/autoload.php';

if (false === \getenv('WITHOUT_HELPER')) {
    ParaTestDeprecations::configure();
}
