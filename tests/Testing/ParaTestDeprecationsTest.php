<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Pierotto\DevStandards\Testing\ParaTestDeprecations;
use Symfony\Component\Process\Process;

final class ParaTestDeprecationsTest extends TestCase
{
    #[TestWith(['brianium/paratest/bin/paratest'])]
    #[TestWith(['phpunit/phpunit/phpunit'])]
    public function testConfiguredFilterAndResolversAreUsed(string $binary): void
    {
        $process = $this->runTestSuite($binary, 'ignored');

        self::assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        self::assertStringContainsString('OK (1 test, 1 assertion)', $process->getOutput());
    }

    #[TestWith(['brianium/paratest/bin/paratest'])]
    #[TestWith(['phpunit/phpunit/phpunit'])]
    public function testOtherDeprecationInAnIsolatedProcessIsStillReported(string $binary): void
    {
        $process = $this->runTestSuite($binary, 'reported');

        self::assertSame(1, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
        self::assertStringContainsString('Deprecated in the application.', $process->getOutput());
    }

    public function testDoesNothingOutsideAWorker(): void
    {
        self::assertFalse(\getenv('PARATEST'));

        $process = new Process([\PHP_BINARY, '-r', \sprintf(
            'require %s; %s::configure(); echo class_exists("PHPUnit\Runner\ErrorHandler", false) ? "loaded" : "untouched";',
            \var_export(\dirname(__DIR__, 2) . '/vendor/autoload.php', true),
            ParaTestDeprecations::class,
        )]);
        $process->mustRun();

        self::assertSame('untouched', $process->getOutput());
    }

    private function runTestSuite(string $binary, string $testSuite): Process
    {
        $process = new Process([
            \PHP_BINARY,
            \dirname(__DIR__, 2) . '/vendor/' . $binary,
            '--configuration=' . __DIR__ . '/Fixture/ParaTest/phpunit.xml',
            '--testsuite=' . $testSuite,
        ], __DIR__ . '/Fixture/ParaTest');
        $process->run();

        return $process;
    }
}
