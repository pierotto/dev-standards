<?php

declare(strict_types=1);

namespace App\Domain\Order;

final class DateArithmetic
{
    /** @param \ArrayObject<int, string> $list */
    public function move(\DateTimeImmutable $date, ?\DateTimeImmutable $optional, \ArrayObject $list): void
    {
        $date->modify('+1 day'); // error
        $optional->modify('+1 day'); // error
        $optional?->modify('+1 day'); // error
        $date->add(new \DateInterval('P1D')); // error
        $date->sub(\DateInterval::createFromDateString('1 day')); // error
        $date->sub(interval: new \DateInterval('P1D')); // error
        $date->sub($this->interval(new \DateInterval('P1D'))); // error error
        $date->add($date->modify('+1 day')->diff($date)); // error error
        $list->append('x');
    }

    public function read(\DateTimeImmutable $date, \DateTimeImmutable $other, \DateInterval $interval): void
    {
        $date->format('Y');
        $date->diff($other);
        $date->setTime(0, 0);
        $date->setDate(2026, 1, 1);
        $date->setISODate(2026, 1);
        $date->setTimestamp(0);
        $interval->format('%d');
    }

    private function interval(\DateInterval $interval): \DateInterval
    {
        return $interval;
    }
}

namespace App\Order\Domain\ValueObject;

final class Period
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day'); // error
    }
}

namespace App\Order\Application\Dto;

final class OrderDates
{
    public function __construct(
        public \DateTimeImmutable $placedAt,
        public \DateInterval $delivery = new \DateInterval('P1D'), // error
    ) {
    }

    public function deliveredAt(): \DateTimeImmutable
    {
        return $this->placedAt->add($this->delivery); // error
    }
}

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Invoice
{
    #[ORM\Column]
    private \DateTimeImmutable $issuedAt;

    public function dueAt(): \DateTimeImmutable
    {
        return $this->issuedAt->modify('+14 days'); // error
    }
}

namespace App;

use Doctrine\ORM\Query\Expr;

final class BusinessDate extends \DateTimeImmutable
{
    public function next(): static
    {
        return parent::modify('+1 day'); // error
    }
}

final class Calendar
{
    public function add(\DateTimeImmutable $date): void
    {
    }

    public function modify(string $name): void
    {
    }
}

final class CalendarController
{
    public function move(\DateTime $mutable, BusinessDate $businessDate): void
    {
        $mutable->modify('+1 day'); // error
        $mutable->add(new \DateInterval('P1D')); // error
        $businessDate->sub(new \DateInterval('P1D')); // error
    }

    public function addElsewhere(Calendar $calendar, Expr\Andx $expression, \DateTimeImmutable $date): void
    {
        $calendar->add($date);
        $calendar->modify('name');
        $expression->add('o.id = 1');
    }
}

function moveDate(\DateTime $date): void
{
    \date_modify($date, '+1 day'); // error
    \date_add($date, new \DateInterval('P1D')); // error
    \date_sub($date, \date_interval_create_from_date_string('1 day')); // error
    \date_interval_create_from_date_string('1 day'); // error
    \date_diff($date, $date);
}

namespace App\Order\Infrastructure\Export;

final class Exporter
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day'); // error
    }
}

namespace App\Order\Infrastructure\Clock;

use App\Order\Application\Clock\ClockInterface;

trait MovesDates
{
    public function addDays(\DateTimeImmutable $date, int $days): \DateTimeImmutable
    {
        return $date->add(new \DateInterval('P' . $days . 'D'));
    }
}

final class MovingClock implements ClockInterface
{
    use MovesDates;

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    public function tomorrow(): \DateTimeImmutable
    {
        return $this->now()->modify('+1 day');
    }
}

namespace App\Tests\Order;

function yesterday(\DateTimeImmutable $date): \DateTimeImmutable
{
    return $date->modify('-1 day');
}

final class PeriodTest
{
    public function testNext(\DateTimeImmutable $date): void
    {
        $date->add(new \DateInterval('P1D'));
    }
}

namespace Vendor;

final class VendorDate
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day');
    }
}
