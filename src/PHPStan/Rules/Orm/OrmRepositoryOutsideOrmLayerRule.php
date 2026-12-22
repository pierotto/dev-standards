<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Outside Infrastructure/Orm, code depends on {Name}RepositoryInterface, never on the
 * Doctrine repository itself. Holding the concrete class is how Doctrine's own findBy(),
 * count() and getQueryBuilder() creep back into application code and pull the ORM entity
 * along with them.
 *
 * @implements Rule<Node\FunctionLike>
 */
final class OrmRepositoryOutsideOrmLayerRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return Node\FunctionLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->codeLayout->isInTest($scope)) {
            return [];
        }

        if (1 === \preg_match('#/Infrastructure/(?:\w+/)*Orm/#', \str_replace('\\', '/', $scope->getFile()))) {
            return [];
        }

        $errors = [];

        foreach ($node->getParams() as $param) {
            $repository = $this->ormRepositoryIn($param->type);
            if (null !== $repository) {
                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Parameter $%s depends on the Doctrine repository %s. Depend on its domain interface instead.',
                    $param->var instanceof Node\Expr\Variable && \is_string($param->var->name) ? $param->var->name : '?',
                    $repository,
                ))->identifier('ddd.ormRepositoryOutsideOrmLayer')->build();
            }
        }

        $repository = $this->ormRepositoryIn($node->getReturnType());
        if (null !== $repository) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Return type is the Doctrine repository %s. Type it against its domain interface instead.',
                $repository,
            ))->identifier('ddd.ormRepositoryOutsideOrmLayer')->build();
        }

        return $errors;
    }

    private function ormRepositoryIn(?Node $type): ?string
    {
        if ($type instanceof Node\NullableType) {
            return $this->ormRepositoryIn($type->type);
        }

        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            foreach ($type->types as $inner) {
                $repository = $this->ormRepositoryIn($inner);
                if (null !== $repository) {
                    return $repository;
                }
            }

            return null;
        }

        if (!$type instanceof Node\Name) {
            return null;
        }

        $name = $type->toString();

        return $this->codeLayout->isOwn($name) && 1 === \preg_match('#\\\\Infrastructure\\\\(?:\w+\\\\)*Orm\\\\Repository\\\\#', $name) ? $name : null;
    }
}
