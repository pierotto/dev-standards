<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\Rule;

/**
 * Forbids a clock in a property of a data object. A promoted property is reported as a parameter.
 *
 * @implements Rule<ClassPropertyNode>
 */
final class NoClockPropertyInDataObjectRule implements Rule
{
    public function __construct(
        private readonly ClockInDataObjectAnalyser $clockInDataObjectAnalyser,
    ) {
    }

    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if ($node->isPromoted() || !$this->clockInDataObjectAnalyser->isDataObject($class, $scope)) {
            return [];
        }

        if (!$this->clockInDataObjectAnalyser->acceptsClock($class->getNativeProperty($node->getName())->getReadableType())) {
            return [];
        }

        return [
            $this->clockInDataObjectAnalyser->createError(
                \sprintf('Property %s::$%s', $class->getDisplayName(), $node->getName()),
                $node->getStartLine(),
            ),
        ];
    }
}
