<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\ORM\Mapping\Entity;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids `new <Entity>()` outside a `*Repository` class or another entity: the repository's
 * `create()` is the one place an entity is instantiated.
 *
 * An entity is recognised by its `#[ORM\Entity]` attribute, not by the namespace it lives in.
 *
 * @implements Rule<New_>
 */
final class NoNewEntityOutsideRepositoryRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeType(): string
    {
        return New_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Node\Name) {
            return [];
        }

        $instantiatedClass = $scope->resolveName($node->class);
        if (!$this->isEntity($instantiatedClass)) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $currentClass = $scope->getClassReflection();
        if ($this->codeLayout->isInTest($scope)
            || \str_ends_with($currentClass->getName(), 'Repository')
            || $this->isEntity($currentClass->getName())
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Instantiating entity "%s" with `new` is forbidden outside a *Repository class. Use the repository\'s `create(...)` method instead.',
                $instantiatedClass,
            ))
                ->identifier('ddd.newEntityOutsideRepository')
                ->build(),
        ];
    }

    private function isEntity(string $className): bool
    {
        return $this->reflectionProvider->hasClass($className)
            && [] !== $this->reflectionProvider->getClass($className)->getNativeReflection()->getAttributes(Entity::class);
    }
}
