<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids converting a date to another timezone, creating a `\DateTimeZone` and changing the default
 * timezone anywhere but in an implementation of a `ClockInterface`.
 *
 * @implements Rule<CallLike>
 */
final class NoTimezoneOutsideClockRule implements Rule
{
    private readonly DateCallFinder $dateCallFinder;

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
        $this->dateCallFinder = new DateCallFinder(
            \DateTimeZone::class,
            [\DateTimeInterface::class => ['settimezone']],
            ['date_default_timezone_set', 'date_timezone_set', 'timezone_open'],
        );
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->codeLayout->isInOwnCode($scope) || $this->codeLayout->isInClock($scope)) {
            return [];
        }

        $call = $this->dateCallFinder->find($node, $scope);
        if (null === $call) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                '%s handles a timezone outside the clock. Use ClockInterface (toUtc(), toTimezone(), toDefaultTimezone(), parseUtc()); the timezone of the application belongs in the configuration.',
                $call,
            ))->identifier('ddd.timezoneOutsideClock')->build(),
        ];
    }
}
