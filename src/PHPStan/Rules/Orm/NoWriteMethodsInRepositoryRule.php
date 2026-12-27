<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\Persistence\ObjectRepository;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids declaring save, delete, remove, persist and flush on a Doctrine repository. It has read
 * methods and `create()`, persistence goes through the entity manager in the use case.
 *
 * A Doctrine repository is a subtype of ObjectRepository or of a `GenericRepositoryInterface`, not
 * anything named so: `remove()` on a search index repository is that repository's own work.
 *
 * @implements Rule<ClassMethod>
 */
final class NoWriteMethodsInRepositoryRule implements Rule
{
    private const array FORBIDDEN_METHOD_NAMES = [
        'save',
        'delete',
        'remove',
        'persist',
        'flush',
    ];

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->codeLayout->isInTest($scope)) {
            return [];
        }

        $methodName = $node->name->toString();
        if (!\in_array($methodName, self::FORBIDDEN_METHOD_NAMES, true)) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        if (!$this->isDoctrineRepository($scope->getClassReflection())) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Doctrine repository method `%s()` is forbidden. Repositories expose only read + `create()`; persistence (persist/flush/remove) is orchestrated by the UseCase via `EntityManagerInterface`.',
                $methodName,
            ))
                ->identifier('ddd.writeMethodsInRepository')
                ->build(),
        ];
    }

    private function isDoctrineRepository(ClassReflection $classReflection): bool
    {
        if ($classReflection->is(ObjectRepository::class)) {
            return true;
        }

        foreach ([$classReflection, ...$classReflection->getInterfaces()] as $type) {
            if (\str_ends_with($type->getName(), '\\GenericRepositoryInterface')) {
                return true;
            }
        }

        return false;
    }
}
