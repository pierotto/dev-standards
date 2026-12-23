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
 * Forbids moving a date and creating a `\DateInterval` anywhere but in an implementation of a
 * `ClockInterface`. An entity, a `Dto` or a `ValueObject` cannot be given a clock, so it is given the
 * computed date.
 *
 * `setTime()`, `setDate()`, `setISODate()`, `setTimestamp()` and `diff()` are allowed.
 *
 * @implements Rule<CallLike>
 */
final class NoDateArithmeticOutsideClockRule implements Rule
{
    private readonly DateCallFinder $dateCallFinder;

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
        $this->dateCallFinder = new DateCallFinder(
            \DateInterval::class,
            [
                \DateTimeInterface::class => ['modify', 'add', 'sub'],
                \DateInterval::class => ['createfromdatestring'],
            ],
            ['date_add', 'date_sub', 'date_modify', 'date_interval_create_from_date_string'],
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
                '%s is date arithmetic outside the clock. Use ClockInterface (addDays(), subDays(), addMinutes(), ...), or pass in the computed date where a clock cannot be injected.',
                $call,
            ))->identifier('ddd.dateArithmeticOutsideClock')->build(),
        ];
    }
}
