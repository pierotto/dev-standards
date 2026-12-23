<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\Rule;

/**
 * Forbids a clock in a method of a data object, a promoted property included.
 *
 * @implements Rule<InClassMethodNode>
 */
final class NoClockParameterInDataObjectRule implements Rule
{
    public function __construct(
        private readonly ClockInDataObjectAnalyser $clockInDataObjectAnalyser,
    ) {
    }

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if (!$this->clockInDataObjectAnalyser->isDataObject($class, $scope)) {
            return [];
        }

        $errors = [];
        $parameters = $node->getOriginalNode()->params;
        foreach ($node->getMethodReflection()->getOnlyVariant()->getParameters() as $index => $parameter) {
            if (isset($parameters[$index]) && $this->clockInDataObjectAnalyser->acceptsClock($parameter->getType())) {
                $errors[] = $this->clockInDataObjectAnalyser->createError(
                    \sprintf('Parameter $%s of %s::%s()', $parameter->getName(), $class->getDisplayName(), $node->getMethodReflection()->getName()),
                    $parameters[$index]->var->getStartLine(),
                );
            }
        }

        return $errors;
    }
}
