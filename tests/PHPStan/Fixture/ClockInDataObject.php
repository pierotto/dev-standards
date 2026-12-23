<?php

declare(strict_types=1);

namespace App\Order\Application\Dto;

use App\Order\Domain\Clock\ClockInterface;
use Psr\Clock\ClockInterface as PsrClockInterface;

final readonly class PromotedClock
{
    public function __construct(
        public \DateTimeImmutable $placedAt,
        private ClockInterface $clock, // parameter error
    ) {
    }
}

final class ClockProperty
{
    private PsrClockInterface $clock; // property error

    private ?ClockInterface $optional = null; // property error

    /** @var ClockInterface */
    private $documented; // property error

    private \DateTimeImmutable $now;
}

final class ClockArgument
{
    public static function create(\DateTimeImmutable $now, ClockInterface|\DateTimeImmutable|null $clock): self // parameter error
    {
        return new self();
    }

    public function isDue(
        \DateTimeImmutable $now,
        ?PsrClockInterface $clock = null, // parameter error
    ): bool {
        return true;
    }

    public function describe(mixed $value, object $object, string $clock): void
    {
    }
}

namespace App\Domain\Order\ValueObject;

use App\Order\Infrastructure\Clock\FrozenClock;

abstract class Period
{
    abstract public function isOver(FrozenClock $clock): bool; // parameter error
}

namespace App\Order\Infrastructure\Clock;

use App\Order\Domain\Clock\ClockInterface;

abstract class FrozenClock implements ClockInterface
{
}

trait ReadsClock
{
    private ClockInterface $traitClock; // property error

    public function useClock(ClockInterface $clock): void // parameter error
    {
    }
}

final class ClockReader
{
    use ReadsClock;

    public function __construct(private ClockInterface $clock)
    {
    }
}

namespace App\Entity;

use App\Order\Domain\Clock\ClockInterface;
use App\Order\Infrastructure\Clock\ReadsClock;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Subscription
{
    use ReadsClock;

    public function isExpired(ClockInterface $clock): bool // parameter error
    {
        return true;
    }
}

#[ORM\Embeddable]
class Validity
{
    public function isExpired(ClockInterface $clock): bool // parameter error
    {
        return true;
    }
}

final class SubscriptionChecker
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function check(ClockInterface $clock): void
    {
    }
}

namespace App\Tests\Order\Dto;

use App\Order\Domain\Clock\ClockInterface;

final readonly class ClockDto
{
    public function __construct(private ClockInterface $clock)
    {
    }
}

namespace Vendor\Dto;

use Psr\Clock\ClockInterface;

final readonly class VendorDto
{
    public function __construct(private ClockInterface $clock)
    {
    }
}
