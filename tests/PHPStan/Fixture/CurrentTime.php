<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Clock;

use App\Order\Application\Clock\ClockInterface;

final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}

final class CurrentTime
{
    public function read(string $stored, int $timestamp): void
    {
        new \DateTimeImmutable(); // error
        new \DateTimeImmutable('today -1 day'); // error
        new \DateTimeImmutable('2026-08-25 00:00:00');
        new \DateTimeImmutable($stored);
        \time(); // error
        \microtime(true);
        \date('Y'); // error
        \date('Y', $timestamp);
        \strtotime('+1 day'); // error
        \strtotime('+1 day', $timestamp);
        \DateTimeImmutable::createFromFormat('Y-m-d', $stored); // error
        \DateTimeImmutable::createFromFormat('!Y-m-d', $stored);
        $this->query('SELECT 1 WHERE placed_at < NOW()'); // error
        $this->query('SELECT 1 WHERE placed_at < :now');
    }

    private function query(string $sql): void
    {
    }
}
