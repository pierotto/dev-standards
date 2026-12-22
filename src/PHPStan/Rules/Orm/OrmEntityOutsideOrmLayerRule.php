<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Outside Infrastructure/Orm, code speaks the domain interface, never the ORM entity.
 *
 * Only type positions are checked. Referring to the entity as a value,
 * `Branch::class` for a Doctrine mapping, a Symfony form's data_class, an API
 * Platform resource, is how those libraries are configured and stays allowed.
 *
 * @implements Rule<Node\FunctionLike>
 */
final class OrmEntityOutsideOrmLayerRule implements Rule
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

        if ($this->isInsideOrmLayer($scope)) {
            return [];
        }

        $errors = [];

        foreach ($node->getParams() as $param) {
            $entity = $this->ormEntityIn($param->type);
            if (null !== $entity) {
                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Parameter $%s is typed against the ORM entity %s. Type it against its domain interface instead.',
                    $param->var instanceof Node\Expr\Variable && \is_string($param->var->name) ? $param->var->name : '?',
                    $entity,
                ))->identifier('ddd.ormEntityOutsideOrmLayer')->build();
            }
        }

        $entity = $this->ormEntityIn($node->getReturnType());
        if (null !== $entity) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Return type is the ORM entity %s. Type it against its domain interface instead.',
                $entity,
            ))->identifier('ddd.ormEntityOutsideOrmLayer')->build();
        }

        return $errors;
    }

    private function isInsideOrmLayer(Scope $scope): bool
    {
        return 1 === \preg_match('#/Infrastructure/(?:\w+/)*Orm/#', \str_replace('\\', '/', $scope->getFile()));
    }

    private function ormEntityIn(?Node $type): ?string
    {
        if ($type instanceof Node\NullableType) {
            return $this->ormEntityIn($type->type);
        }

        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            foreach ($type->types as $inner) {
                $entity = $this->ormEntityIn($inner);
                if (null !== $entity) {
                    return $entity;
                }
            }

            return null;
        }

        if (!$type instanceof Node\Name) {
            return null;
        }

        $name = $type->toString();

        return $this->codeLayout->isOwn($name) && 1 === \preg_match('#\\\\Infrastructure\\\\(?:\w+\\\\)*Orm\\\\Entity\\\\#', $name) ? $name : null;
    }
}
