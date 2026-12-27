<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids `createQueryBuilder()`, `getRepository()` and `createQuery()` on a Doctrine object outside
 * a `*Repository` class. Judged by the type of the receiver, a method of the same name elsewhere passes.
 *
 * @implements Rule<MethodCall>
 */
final class NoDoctrineQueryOutsideRepositoryRule implements Rule
{
    private const string REPOSITORY_CLASS_PATTERN = '#Repository$#';

    private const array FORBIDDEN_METHODS = [
        'createQueryBuilder',
        'getRepository',
        'createQuery',
    ];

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

        $currentClass = $scope->getClassReflection()->getName();
        if (!$this->codeLayout->isOwn($currentClass)) {
            return [];
        }

        $shortName = $scope->getClassReflection()->getNativeReflection()->getShortName();
        if (1 === \preg_match(self::REPOSITORY_CLASS_PATTERN, $shortName)) {
            return [];
        }

        $calleeType = $scope->getType($node->var);
        if (!$this->isDoctrineReceiver($calleeType)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                "Doctrine query method '%s' must only be called inside a *Repository class, services/handlers/providers must not hold queries directly.",
                $methodName,
            ))
                ->identifier('ddd.doctrineQueryOutsideRepository')
                ->build(),
        ];
    }

    private function isDoctrineReceiver(Type $type): bool
    {
        $doctrineTypes = [
            new ObjectType(EntityManagerInterface::class),
            new ObjectType(ObjectManager::class),
            new ObjectType(ManagerRegistry::class),
            new ObjectType(Connection::class),
        ];

        foreach ($doctrineTypes as $doctrineType) {
            if ($doctrineType->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }

        return false;
    }
}
