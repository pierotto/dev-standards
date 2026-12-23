<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use Doctrine\ORM\Mapping\Embeddable;
use Doctrine\ORM\Mapping\Entity;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Psr\Clock\ClockInterface;

/**
 * Tells whether a `Dto`, a `ValueObject`, an entity or an embeddable takes a clock. A clock is
 * a service, a data object is given the date by its caller.
 */
final readonly class ClockInDataObjectAnalyser
{
    public function __construct(
        private CodeLayout $codeLayout,
    ) {
    }

    public function isDataObject(ClassReflection $class, Scope $scope): bool
    {
        if ($this->codeLayout->isInTest($scope)) {
            return false;
        }

        if ($this->codeLayout->isOwn($class->getName()) && $this->codeLayout->isDataObject($class->getName())) {
            return true;
        }

        $reflection = $class->getNativeReflection();

        return [] !== $reflection->getAttributes(Entity::class) || [] !== $reflection->getAttributes(Embeddable::class);
    }

    public function acceptsClock(Type $type): bool
    {
        $clock = new ObjectType(ClockInterface::class);
        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            if ($clock->isSuperTypeOf($member)->yes()) {
                return true;
            }
        }

        return false;
    }

    public function createError(string $subject, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(\sprintf(
            '%s is a clock, a service that does not belong in a data object. Compute the date in the caller and pass it in.',
            $subject,
        ))
            ->identifier('ddd.clockInDataObject')
            ->line($line)
            ->build();
    }
}
