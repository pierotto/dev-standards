<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\Persistence\ObjectManager;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Pierotto\DevStandards\PHPStan\EventListenerDetector;
use Pierotto\DevStandards\PHPStan\MessageHandlerDetector;

/**
 * Allows `flush()` on an entity manager only in `Application\UseCase`, `Application\Transaction` and
 * a listener or a subscriber in Infrastructure, so that one place decides when the changes are saved.
 * `persist()` and `remove()` only prepare them and stay allowed.
 *
 * A message handler is left to NoPersistFlushInHandlerRule, otherwise both would report the same call.
 *
 * @implements Rule<MethodCall>
 */
final class NoFlushOutsideUseCaseRule implements Rule
{
    /** Doctrine calls these in the middle of `flush()`, `persist()` or `remove()` and does not support a `flush()` there. */
    private const array UNFINISHED_SAVE_EVENTS = [
        'onflush',
        'preflush',
        'prepersist',
        'preupdate',
        'preremove',
        'postpersist',
        'postupdate',
        'postremove',
    ];

    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly MessageHandlerDetector $messageHandlerDetector,
        private readonly EventListenerDetector $eventListenerDetector,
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

        $isInfrastructure = CodeLayout::INFRASTRUCTURE === $this->codeLayout->findLayer($namespace);
        if ($isInfrastructure && $scope->isInClass() && $this->eventListenerDetector->isListener($scope->getClassReflection())) {
            if (!$this->isInUnfinishedSave($scope, $scope->getClassReflection())) {
                return [];
            }

            return [
                RuleErrorBuilder::message('`flush()` on an EntityManager is not supported in a Doctrine event that runs in the middle of another save, add a new record to that save in `onFlush` of an `#[AsDoctrineListener]` with `persist()` and `computeChangeSet()`.')
                    ->identifier('ddd.flushOutsideUseCase')
                    ->build(),
            ];
        }

        return [
            RuleErrorBuilder::message('`flush()` on an EntityManager is allowed only in Application\UseCase, Application\Transaction and a listener or a subscriber in Infrastructure, save the changes in the use case.')
                ->identifier('ddd.flushOutsideUseCase')
                ->build(),
        ];
    }

    /**
     * Only a Doctrine listener: a Symfony subscriber may have a method of the same name for its own event.
     */
    private function isInUnfinishedSave(Scope $scope, ClassReflection $classReflection): bool
    {
        return \in_array(\strtolower($scope->getFunctionName() ?? ''), self::UNFINISHED_SAVE_EVENTS, true)
            && $this->eventListenerDetector->isDoctrineListener($classReflection);
    }
}
