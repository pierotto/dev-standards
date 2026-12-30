<?php

declare(strict_types=1);

use Pierotto\DevStandards\Testing\TestDatabaseLock;

require \dirname(__DIR__, 3) . '/vendor/autoload.php';

\assert(isset($argv));

TestDatabaseLock::acquire($argv[1], (int) $argv[2]);

if ('child' === ($argv[3] ?? '')) {
    \passthru(\sprintf('%s %s %s 0 < /dev/null', \PHP_BINARY, \escapeshellarg(__FILE__), \escapeshellarg($argv[1])));
}

echo "locked\n";

\fgets(\STDIN);
