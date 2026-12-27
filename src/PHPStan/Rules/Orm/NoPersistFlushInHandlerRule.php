<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\Persistence\ObjectManager;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Pierotto\DevStandards\PHPStan\MessageHandlerDetector;

/**
 * Forbids `persist()`, `flush()` and `remove()` on an entity manager inside a Messenger handler. A
 * handler is a thin layer, persistence belongs to the use case it calls.
 *
 * A handler is recognised by `#[AsMessageHandler]`, not by its name: cron entry points, webhooks and
 * event listeners carry the suffix too, and for those persistence is the work.
 *
 * @implements Rule<MethodCall>
 */
final class NoPersistFlushInHandlerRule implements Rule
{
    private const array FORBIDDEN_METHODS = ['persist', 'flush', 'remove'];

    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly MessageHandlerDetector $messageHandlerDetector,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->codeLayout->isInTest($scope)) {
            return [];
        }

        if (!$node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        if (!\in_array($methodName, self::FORBIDDEN_METHODS, true)) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        if (!$this->messageHandlerDetector->isMessageHandler($scope->getClassReflection())) {
            return [];
        }

        $calleeType = $scope->getType($node->var);
        $objectManagerType = new ObjectType(ObjectManager::class);
        if (!$objectManagerType->isSuperTypeOf($calleeType)->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                '`%s()` on an EntityManager is forbidden inside a `#[AsMessageHandler]` class. Handler is a thin layer, persistence orchestration belongs to the UseCase.',
                $methodName,
            ))
                ->identifier('ddd.persistFlushInHandler')
                ->build(),
        ];
    }
}
