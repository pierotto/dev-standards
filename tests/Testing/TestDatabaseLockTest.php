<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Tests\Testing;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

final class TestDatabaseLockTest extends TestCase
{
    /** @var list<Process> */
    private array $processes = [];

    protected function tearDown(): void
    {
        foreach ($this->processes as $process) {
            $process->stop(0);
        }
    }

    public function testSecondRunWaitsUntilTheFirstOneFinishes(): void
    {
        $input = new InputStream();
        $first = $this->start($this->serverUrl() . '/shop', '_test', input: $input);
        $this->waitForLock($first);

        $second = $this->start($this->serverUrl() . '/shop', '_test');
        $second->waitUntil(static fn (string $type, string $output): bool => \str_contains($output, 'waiting'));
        self::assertMatchesRegularExpression('/^Another test run is using the database shop_test on \S+:\d+, waiting up to 60 s/', $second->getErrorOutput());
        \usleep(500_000);
        self::assertSame('', $second->getOutput());

        $input->close();
        $first->wait();
        $this->waitForLock($second);
    }

    public function testKilledRunReleasesTheLock(): void
    {
        $first = $this->start($this->serverUrl() . '/shop');
        $this->waitForLock($first);
        $second = $this->start($this->serverUrl() . '/shop');
        $second->waitUntil(static fn (string $type, string $output): bool => \str_contains($output, 'waiting'));

        $first->signal(9);

        $this->waitForLock($second);
    }

    public function testRunGivesUpAfterTheLimit(): void
    {
        $this->waitForLock($this->start($this->serverUrl() . '/shop'));

        $second = $this->start($this->serverUrl() . '/shop', waitSeconds: 1);

        self::assertSame(255, $second->wait());
        self::assertStringContainsString('Another test run has been using the database shop on', $second->getErrorOutput());
    }

    #[TestWith(['/shop', '_test', '2'])]
    #[TestWith(['/shop', '_test_branch_', '1'])]
    #[TestWith(['/Shop', '_test', '1'])]
    #[TestWith(['/blog', '_test', '1'])]
    public function testRunOnAnotherDatabaseDoesNotWait(string $path, string $suffix, string $token): void
    {
        $this->waitForLock($this->start($this->serverUrl() . '/shop', '_test', token: '1'));

        $second = $this->start($this->serverUrl() . $path, $suffix, 0, $token);

        $this->waitForLock($second);
        self::assertSame('', $second->getErrorOutput());
    }

    public function testDatabaseIsTheSameWhereverItsNameComesFrom(): void
    {
        $this->waitForLock($this->start($this->serverUrl() . '/shop?charset=utf8mb4', '_test', token: '1'));

        self::assertSame(255, $this->start($this->serverUrl() . '/shop_test1', waitSeconds: 0)->wait());
    }

    public function testLongestNameOfADatabaseIsLocked(): void
    {
        $this->waitForLock($this->start($this->serverUrl() . '/' . \str_repeat('a', 64)));
    }

    public function testChildProcessOfTheRunDoesNotWaitForItsParent(): void
    {
        $process = $this->start($this->serverUrl() . '/shop', mode: 'child');
        $process->waitUntil(static fn (): bool => 2 === \substr_count($process->getOutput(), 'locked'));

        self::assertSame('', $process->getErrorOutput());
    }

    public function testLockOutlivesTheIdleLimitOfTheServer(): void
    {
        $url = \parse_url($this->serverUrl());
        self::assertIsArray($url);
        $server = new \PDO(
            \sprintf('mysql:host=%s;port=%d', $url['host'] ?? '', $url['port'] ?? 3306),
            $url['user'] ?? '',
            \rawurldecode($url['pass'] ?? ''),
        );
        $statement = $server->query('SELECT @@GLOBAL.wait_timeout');
        self::assertNotFalse($statement);
        $limit = $statement->fetchColumn();
        self::assertIsNumeric($limit);
        $server->exec('SET GLOBAL wait_timeout = 1');

        try {
            $this->waitForLock($this->start($this->serverUrl() . '/shop'));
        } finally {
            $server->exec('SET GLOBAL wait_timeout = ' . $limit);
        }

        \sleep(3);

        self::assertSame(255, $this->start($this->serverUrl() . '/shop', waitSeconds: 0)->wait());
    }

    public function testRejectedLoginDoesNotPrintThePassword(): void
    {
        $url = \preg_replace('~(?<=:)[^:@/]+(?=@)~', 'top-secret', $this->serverUrl());

        $process = $this->start($url . '/shop');

        self::assertSame(255, $process->wait());
        $output = $process->getOutput() . $process->getErrorOutput();
        self::assertStringContainsString('Access denied', $output);
        self::assertStringNotContainsString('top-secret', $output);
    }

    #[TestWith([''])]
    #[TestWith(['mysql://root:top-secret@localhost'])]
    #[TestWith(['mysql://root:12/top-secret@localhost/shop'])]
    #[TestWith(['mysql://root:12#top-secret@localhost/shop'])]
    #[TestWith(['mysql://root:12?top-secret@localhost/shop'])]
    #[TestWith(['mysql://root:top/secret@localhost/shop'])]
    #[TestWith(['postgresql://root:top-secret@localhost/shop'])]
    #[TestWith(['sqlite:///top-secret.db'])]
    public function testUnusableUrlIsRejectedWithoutPrintingIt(string $url): void
    {
        $process = $this->start($url);

        self::assertSame(255, $process->wait());
        $output = $process->getOutput() . $process->getErrorOutput();
        self::assertStringContainsString('DATABASE_URL must look like', $output);
        self::assertStringNotContainsString('secret', $output);
    }

    private function serverUrl(): string
    {
        $url = \getenv('TEST_DATABASE_SERVER_URL');
        if (false === $url) {
            self::markTestSkipped('Set TEST_DATABASE_SERVER_URL to run the tests of the lock.');
        }

        return $url;
    }

    private function start(
        string $url,
        string $suffix = '',
        int $waitSeconds = 60,
        string $token = '',
        string $mode = '',
        InputStream $input = new InputStream(),
    ): Process {
        $process = new Process(
            [
                \PHP_BINARY,
                '-d', 'display_errors=stderr',
                '-d', 'zend.exception_ignore_args=0',
                '-d', 'zend.exception_string_param_max_len=1000',
                __DIR__ . '/Fixture/hold-lock.php',
                $suffix,
                (string) $waitSeconds,
                $mode,
            ],
            env: ['DATABASE_URL' => $url, 'TEST_TOKEN' => $token],
            input: $input,
            timeout: 30,
        );
        $process->start();
        $this->processes[] = $process;

        return $process;
    }

    private function waitForLock(Process $process): void
    {
        $locked = $process->waitUntil(static fn (string $type, string $output): bool => \str_contains($output, 'locked'));

        self::assertTrue($locked, $process->getErrorOutput());
    }
}
