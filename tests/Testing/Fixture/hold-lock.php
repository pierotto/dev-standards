<?php

declare(strict_types=1);

use Pierotto\DevStandards\Testing\TestDatabaseLock;
use Symfony\Component\Process\Process;

require \dirname(__DIR__, 3) . '/vendor/autoload.php';

\assert(isset($argv));

[, $suffix, $waitSeconds] = $argv;
$childToken = $argv[3] ?? null;

TestDatabaseLock::acquire($suffix, (int) $waitSeconds);

if (null !== $childToken) {
    $child = new Process([\PHP_BINARY, __FILE__, $suffix, '0'], env: ['TEST_TOKEN' => $childToken], input: '');
    $child->run();
    echo $child->getOutput(), $child->getErrorOutput();
}

echo "locked\n";

\fgets(\STDIN);
