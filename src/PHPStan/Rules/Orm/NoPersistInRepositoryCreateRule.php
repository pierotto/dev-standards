<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids `->persist(...)` inside any `*Repository::create()` method.
 * Repository `create()` must only instantiate and return the entity; persist
 * belongs to the UseCase/Handler.
 *
 * @implements Rule<MethodCall>
 */
final class NoPersistInRepositoryCreateRule implements Rule
{
    private const string REPOSITORY_CLASS_PATTERN = '#Repository$#';

    public function __construct(
        private readonly CodeLayout $codeLayout,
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

        if (!$node->name instanceof Identifier || 'persist' !== $node->name->toString()) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if (1 !== \preg_match(self::REPOSITORY_CLASS_PATTERN, $classReflection->getName())) {
            return [];
        }

        $functionReflection = $scope->getFunction();
        if (null === $functionReflection || 'create' !== $functionReflection->getName()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Repository `create()` must not call `persist()`. Return the new instance unflushed; persistence belongs to the UseCase/Handler.',
            )
                ->identifier('ddd.persistInRepositoryCreate')
                ->build(),
        ];
    }
}
