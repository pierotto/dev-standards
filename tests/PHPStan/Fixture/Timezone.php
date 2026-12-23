<?php

declare(strict_types=1);

namespace App;

final class Schedule
{
    public function setTimezone(string $timezone): void
    {
    }
}

final class ScheduleController
{
    public function convert(\DateTimeImmutable $date, ?\DateTime $mutable, \DateTimeZone $timezone, string $stored): void
    {
        $date->setTimezone($timezone); // error
        $date->setTimezone(new \DateTimeZone('UTC')); // error
        $mutable?->setTimezone(\timezone_open('UTC')); // error
        new \DateTimeImmutable($stored, new \DateTimeZone('UTC')); // error
        new \DateTimeZone('Europe/Prague'); // error
    }

    public function read(\DateTimeImmutable $date, Schedule $schedule): void
    {
        $schedule->setTimezone('UTC');
        $date->getTimezone()->getName();
        $date->modify('+1 day');
        \date_default_timezone_get();
    }
}

function convertDate(\DateTime $date): void
{
    \date_default_timezone_set('UTC'); // error
    \date_timezone_set($date, \timezone_open('UTC')); // error
    \timezone_open('UTC'); // error
}

namespace App\Order\Domain\ValueObject;

final class LocalDate
{
    public function toUtc(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->setTimezone(new \DateTimeZone('UTC')); // error
    }
}

namespace App\Order\Application\Dto;

final class LocalDates
{
    public function __construct(
        public \DateTimeZone $timezone = new \DateTimeZone('UTC'), // error
    ) {
    }
}

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Shipment
{
    #[ORM\Column]
    private \DateTimeImmutable $sentAt;

    public function sentAt(\DateTimeZone $timezone): \DateTimeImmutable
    {
        return $this->sentAt->setTimezone($timezone); // error
    }
}

namespace App\Order\Infrastructure\Export;

final class LocalExporter
{
    public function export(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('c'); // error
    }
}

namespace App\Order\Infrastructure\Clock;

use App\Order\Application\Clock\ClockInterface;

final class UtcClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return (new \DateTimeImmutable())->setTimezone(new \DateTimeZone('UTC'));
    }
}

namespace App\Tests\Order;

function utc(): \DateTimeZone
{
    return new \DateTimeZone('UTC');
}

final class LocalDateTest
{
    public function testToUtc(\DateTimeImmutable $date): void
    {
        \date_default_timezone_set('UTC');
        $date->setTimezone(new \DateTimeZone('UTC'));
    }
}

namespace Vendor;

final class VendorTimezone
{
    public function utc(): \DateTimeZone
    {
        return new \DateTimeZone('UTC');
    }
}
