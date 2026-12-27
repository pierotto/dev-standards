<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\Persistence\ObjectManager;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Pierotto\DevStandards\PHPStan\MessageHandlerDetector;

/**
 * Allows `flush()` on an entity manager only in `Application\UseCase` and `Application\Transaction`,
 * so that one place decides when the changes are saved. `persist()` and `remove()` only prepare them
 * and stay allowed.
 *
 * A message handler is left to NoPersistFlushInHandlerRule, otherwise both would report the same call.
 *
 * @implements Rule<MethodCall>
 */
final class NoFlushOutsideUseCaseRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly MessageHandlerDetector $messageHandlerDetector,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || 'flush' !== $node->name->toLowerString()) {
            return [];
        }

        $namespace = $scope->getNamespace() . '\\';
        if ($this->codeLayout->isInTest($scope)
            || null === $this->codeLayout->findLayer($namespace)
            || $this->codeLayout->isInApplicationFolder($namespace, 'UseCase', 'Transaction')
        ) {
            return [];
        }

        if ($scope->isInClass() && $this->messageHandlerDetector->isMessageHandler($scope->getClassReflection())) {
            return [];
        }

        if (!(new ObjectType(ObjectManager::class))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message('`flush()` on an EntityManager is allowed only in Application\UseCase and Application\Transaction, save the changes in the use case.')
                ->identifier('ddd.flushOutsideUseCase')
                ->build(),
        ];
    }
}
