<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\Testing;

/**
 * Keeps two test runs from using one test database at the same time. The database server holds the
 * lock and releases it when the connection of this process closes, however the process ends.
 */
final class TestDatabaseLock
{
    private const array SCHEMES = ['mysql', 'mysql2', 'mysqli', 'mariadb', 'pdo-mysql'];

    private const int IDLE_CONNECTION_TIMEOUT = 86400;

    /** @var list<\PDO> */
    private static array $connections = []; // @phpstan-ignore property.onlyWritten (an open connection is the lock)

    /**
     * Locks the database of `DATABASE_URL` followed by the suffix and `TEST_TOKEN`.
     *
     * @param int $waitSeconds how long to wait for another run
     *
     * @throws \RuntimeException when the lock cannot be acquired
     */
    public static function acquire(string $suffix = '', int $waitSeconds = 3600): void
    {
        [$server, $database] = self::parseDatabaseUrl(self::environment('DATABASE_URL'));
        $database .= $suffix . self::environment('TEST_TOKEN');

        $address = \sprintf('%s:%d', $server['host'], $server['port']);

        // The lock is shared by the whole server, and MySQL allows only 64 characters.
        $lock = 'test-database:' . \hash('xxh128', $database);

        // PHPUnit runs the bootstrap again in a test with process isolation, whose parent holds the lock.
        $marker = 'TEST_DATABASE_LOCK_' . \hash('xxh128', $address . '/' . $database);
        if (false !== \getenv($marker)) {
            return;
        }

        try {
            $connection = new \PDO(
                \sprintf('mysql:host=%s;port=%d', $server['host'], $server['port']),
                $server['user'],
                $server['password'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION],
            );
            // The connection is idle for the whole run, a server with a short limit would close it.
            $connection->exec(\sprintf('SET SESSION wait_timeout = %d', self::IDLE_CONNECTION_TIMEOUT));

            if (!self::getLock($connection, $lock, 0)) {
                \fwrite(\STDERR, \sprintf(
                    "Another test run is using the database %s on %s, waiting up to %d s for it to finish.\n",
                    $database,
                    $address,
                    $waitSeconds,
                ));

                if (!self::getLock($connection, $lock, $waitSeconds)) {
                    throw new \RuntimeException(\sprintf(
                        'Another test run has been using the database %s on %s for more than %d s.',
                        $database,
                        $address,
                        $waitSeconds,
                    ));
                }
            }
        } catch (\PDOException $exception) {
            throw new \RuntimeException(\sprintf(
                'Cannot lock the test database %s on %s: %s',
                $database,
                $address,
                $exception->getMessage(),
            ));
        }

        self::$connections[] = $connection;
        \putenv($marker . '=1');
        // symfony/process passes to a child only the variables that are here too.
        $_SERVER[$marker] = '1';
    }

    private static function getLock(\PDO $connection, string $lock, int $waitSeconds): bool
    {
        $statement = $connection->prepare('SELECT GET_LOCK(?, ?)');
        $statement->bindValue(1, $lock);
        $statement->bindValue(2, $waitSeconds, \PDO::PARAM_INT);
        $statement->execute();
        $result = $statement->fetchColumn();

        if (null === $result) {
            throw new \RuntimeException('The database server interrupted the waiting for the test database.');
        }

        return 1 === (int) $result;
    }

    /**
     * @return array{array{host: string, port: int, user: string, password: string}, string}
     */
    private static function parseDatabaseUrl(#[\SensitiveParameter] string $url): array
    {
        $parts = \parse_url($url);
        $path = \substr($parts['path'] ?? '', 1);

        // The rest of a password with an unencoded "/", "?" or "#" ends up behind the host, where the
        // path is printed as the name of the database.
        if (
            !isset($parts['scheme'], $parts['host'])
            || !\in_array($parts['scheme'], self::SCHEMES, true)
            || '' === $path
            || \str_contains($path, '/')
            || \str_contains($path . ($parts['query'] ?? '') . ($parts['fragment'] ?? ''), '@')
        ) {
            throw new \RuntimeException('DATABASE_URL must look like mysql://user:password@host:3306/database, with special characters in the password percent-encoded.');
        }

        return [
            [
                'host' => $parts['host'],
                'port' => $parts['port'] ?? 3306,
                'user' => \rawurldecode($parts['user'] ?? ''),
                'password' => \rawurldecode($parts['pass'] ?? ''),
            ],
            \rawurldecode($path),
        ];
    }

    /**
     * Reads the variable in the same order as `%env()%` of Symfony, so that the name of the database
     * is the one the application connects to.
     */
    private static function environment(string $name): string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? \getenv($name);

        return \is_scalar($value) ? (string) $value : '';
    }
}
