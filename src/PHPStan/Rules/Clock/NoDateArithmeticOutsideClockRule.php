<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids `modify()`, `add()` and `sub()` on a DateTimeImmutable and `new \DateInterval` in the Domain
 * and Application layers. Date arithmetic there goes through the project's ClockInterface.
 *
 * A `Dto` or `ValueObject` is exempt: it cannot be given a service, and it works with the date it holds.
 *
 * @implements Rule<CallLike>
 */
final class NoDateArithmeticOutsideClockRule implements Rule
{
    private const array FORBIDDEN_METHODS = ['modify', 'add', 'sub'];

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return list<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$scope->isInClass()) {
            return [];
        }

        $currentClass = $scope->getClassReflection()->getName();
        if (!$this->codeLayout->isDomainOrApplication($currentClass) || $this->codeLayout->isDataObject($currentClass)) {
            return [];
        }

        $forbidden = match (true) {
            $node instanceof MethodCall => $this->findForbiddenMethod($node, $scope),
            $node instanceof New_ => $this->findInterval($node, $scope),
            default => null,
        };

        if (null === $forbidden) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                '`%s` is forbidden in Domain/Application, use `ClockInterface` (addDays, subDays, addMinutes, ...) so dates stay testable and timezone-safe.',
                $forbidden,
            ))
                ->identifier('ddd.dateArithmeticOutsideClock')
                ->build(),
        ];
    }

    private function findForbiddenMethod(MethodCall $node, Scope $scope): ?string
    {
        if (!$node->name instanceof Identifier) {
            return null;
        }

        $method = $node->name->toLowerString();
        if (!\in_array($method, self::FORBIDDEN_METHODS, true)) {
            return null;
        }

        return (new ObjectType(\DateTimeImmutable::class))->isSuperTypeOf($scope->getType($node->var))->yes()
            ? \sprintf('DateTimeImmutable::%s()', $method)
            : null;
    }

    private function findInterval(New_ $node, Scope $scope): ?string
    {
        return (new ObjectType(\DateInterval::class))->isSuperTypeOf($scope->getType($node))->yes()
            ? 'new \DateInterval'
            : null;
    }
}
