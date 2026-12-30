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
        $this->waitUntil(static fn (): bool => \str_contains($second->getErrorOutput(), 'waiting'), $second);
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
        $this->waitUntil(static fn (): bool => \str_contains($second->getErrorOutput(), 'waiting'), $second);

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
        $process = $this->start($this->serverUrl() . '/shop', token: '1', childToken: '1');
        $this->waitUntil(static fn (): bool => 2 === \substr_count($process->getOutput(), 'locked'), $process);

        self::assertSame('', $process->getErrorOutput());
    }

    public function testChildProcessWithItsOwnDatabaseLocksIt(): void
    {
        $this->waitForLock($this->start($this->serverUrl() . '/shop', token: '2'));

        $process = $this->start($this->serverUrl() . '/shop', token: '1', childToken: '2');

        $this->waitForLock($process);
        self::assertStringContainsString('Another test run has been using the database shop2 on', $process->getOutput());
    }

    public function testEncodedCharactersInTheUrlAreDecoded(): void
    {
        $url = \str_replace('://root:', '://%72oot:', $this->serverUrl());
        self::assertNotSame($this->serverUrl(), $url);
        $url = \preg_replace('~(?<=:)s(?=[^:@/]*@)~', '%73', $url);

        $this->waitForLock($this->start($url . '/sh%6Fp'));

        self::assertSame(255, $this->start($this->serverUrl() . '/shop', waitSeconds: 0)->wait());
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
    #[TestWith(['mysql://root:12/secret?x@localhost/shop'])]
    #[TestWith(['mysql://root:12/secret#x@localhost/shop'])]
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
        ?string $childToken = null,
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
                ...(null === $childToken ? [] : [$childToken]),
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
        $this->waitUntil(static fn (): bool => \str_contains($process->getOutput(), 'locked'), $process);
    }

    /**
     * @param \Closure(): bool $condition
     */
    private function waitUntil(\Closure $condition, Process $process): void
    {
        $deadline = \microtime(true) + 30;
        while (!$condition()) {
            self::assertTrue($process->isRunning() && \microtime(true) < $deadline, $process->getOutput() . $process->getErrorOutput());
            \usleep(20_000);
        }
    }
}
