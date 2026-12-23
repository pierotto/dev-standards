<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Finds calls that work with a date and the creation of the value they take. The value is not reported
 * on its own inside such a call: `$date->sub(new \DateInterval('P1D'))` is one finding.
 */
final readonly class DateCallFinder
{
    /**
     * @param class-string $valueClass
     * @param array<class-string, list<string>> $methods lowercase names by class
     * @param list<string> $functions lowercase names
     */
    public function __construct(
        private string $valueClass,
        private array $methods,
        private array $functions,
    ) {
    }

    public function find(CallLike $node, Scope $scope): ?string
    {
        $call = match (true) {
            $node instanceof New_ => $this->isA($scope->getType($node), $this->valueClass) ? 'new \\' . $this->valueClass : null,
            $node instanceof MethodCall => $this->findMethod($node->name, TypeCombinator::removeNull($scope->getType($node->var))),
            $node instanceof StaticCall && $node->class instanceof Name => $this->findMethod($node->name, $scope->resolveTypeByName($node->class)),
            $node instanceof FuncCall && $node->name instanceof Name => $this->findFunction($node->name->toLowerString()),
            default => null,
        };

        return null !== $call && $this->createsValue($node, $scope) && $this->isArgumentOfFoundCall($scope) ? null : $call;
    }

    private function findMethod(Node $name, Type $type): ?string
    {
        if (!$name instanceof Identifier) {
            return null;
        }

        foreach ($this->methods as $class => $methods) {
            if (\in_array($name->toLowerString(), $methods, true) && $this->isA($type, $class)) {
                return $name->toString() . '()';
            }
        }

        return null;
    }

    private function findFunction(string $function): ?string
    {
        return \in_array($function, $this->functions, true) ? $function . '()' : null;
    }

    private function createsValue(CallLike $node, Scope $scope): bool
    {
        return !(new ObjectType($this->valueClass))->isSuperTypeOf($scope->getType($node))->no();
    }

    private function isArgumentOfFoundCall(Scope $scope): bool
    {
        $calls = $scope->getFunctionCallStack();
        $call = \end($calls);
        if (false === $call) {
            return false;
        }

        return null !== ($call instanceof MethodReflection
            ? $this->findMethod(new Identifier($call->getName()), new ObjectType($call->getDeclaringClass()->getName()))
            : $this->findFunction(\strtolower($call->getName())));
    }

    private function isA(Type $type, string $class): bool
    {
        return (new ObjectType($class))->isSuperTypeOf($type)->yes();
    }
}
