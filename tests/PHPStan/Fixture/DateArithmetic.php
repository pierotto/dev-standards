<?php

declare(strict_types=1);

namespace App\Domain\Order;

final class DateArithmetic
{
    /** @param \ArrayObject<int, string> $list */
    public function move(\DateTimeImmutable $date, \ArrayObject $list): void
    {
        $date->modify('+1 day'); // error
        $date->add(new \DateInterval('P1D')); // error error
        $date->format('Y');
        $list->append('x');
    }
}

namespace App\Order\Domain\ValueObject;

final class Period
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day');
    }
}

namespace App\Order\Application\Http\View;

final class DeliveryPage
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day'); // error
    }
}

namespace App\Order\Infrastructure\Export;

final class Exporter
{
    public function next(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('+1 day');
    }
}
