<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Service;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\TypeCombinator;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids calling an object of an own class as a function, `($this->publishOrder)($order)`, and the same
 * written as `->__invoke()`. The name of the method says what the call does. `__invoke()` stays for the
 * callers outside the application: the framework, a message bus.
 *
 * A closure and an object from a library, such as a decorated factory, have no other method to call.
 *
 * @implements Rule<CallLike>
 */
final class NoInvokableServiceCallRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $invoked = $this->findInvoked($node);
        if (null === $invoked || !$this->codeLayout->isInOwnCode($scope)) {
            return [];
        }

        foreach (TypeCombinator::removeNull($scope->getType($invoked))->getObjectClassNames() as $className) {
            if ($this->codeLayout->isOwn($className)) {
                return [
                    RuleErrorBuilder::message(\sprintf('%s is called as a function, give it a method with a name that says what it does.', $className))
                        ->identifier('ddd.invokableServiceCall')
                        ->build(),
                ];
            }
        }

        return [];
    }

    private function findInvoked(CallLike $node): ?Expr
    {
        if ($node instanceof FuncCall) {
            return $node->name instanceof Expr ? $node->name : null;
        }

        if ($node instanceof MethodCall && $node->name instanceof Identifier && '__invoke' === $node->name->toLowerString()) {
            return $node->var;
        }

        return null;
    }
}
