<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\ORM\Mapping\Column;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;
use Pierotto\DevStandards\PHPStan\ArgumentFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * A column type is named by a constant, Types::… or a custom type's NAME, never by a
 * string, so PHPStan catches a misspelt type before Doctrine does. A date column is never
 * mutable: the codebase reads dates as \DateTimeImmutable only. A column without `type:`
 * takes its type from the property, so a \DateTime property is a mutable column too.
 *
 * @implements Rule<ClassPropertyNode>
 */
final class NoStringOrMutableColumnTypeRule implements Rule
{
    private const int TYPE_POSITION = 1;

    private const array MUTABLE_DATE_TYPES = [
        'DATE_MUTABLE',
        'DATETIME_MUTABLE',
        'DATETIMETZ_MUTABLE',
        'TIME_MUTABLE',
    ];

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->codeLayout->isInTest($scope)) {
            return [];
        }

        $column = $this->findColumn($node, $scope);
        if (null === $column) {
            return [];
        }

        $type = ArgumentFinder::find($column->args, self::TYPE_POSITION, 'type');

        return null === $type ? $this->checkInferredType($node) : $this->checkExplicitType($type);
    }

    private function findColumn(ClassPropertyNode $node, Scope $scope): ?Node\Attribute
    {
        foreach ($node->getOriginalNode()->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (Column::class === $scope->resolveName($attribute->name)) {
                    return $attribute;
                }
            }
        }

        return null;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkExplicitType(Node\Expr $type): array
    {
        if ($type instanceof Node\Scalar\String_) {
            return [
                RuleErrorBuilder::message(\sprintf(
                    "Column type '%s' is a string. Use a Doctrine\\DBAL\\Types\\Types constant or the custom type's NAME.",
                    $type->value,
                ))->identifier('ddd.ormColumnType')->build(),
            ];
        }

        if ($type instanceof Node\Expr\ClassConstFetch
            && $type->name instanceof Node\Identifier
            && \in_array($type->name->toString(), self::MUTABLE_DATE_TYPES, true)
        ) {
            return [
                RuleErrorBuilder::message(\sprintf(
                    'Column type %s is mutable. Use its _IMMUTABLE counterpart.',
                    $type->name->toString(),
                ))->identifier('ddd.ormColumnType')->build(),
            ];
        }

        return [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkInferredType(ClassPropertyNode $node): array
    {
        $nativeType = $node->getNativeType();
        if (null === $nativeType) {
            return [];
        }

        $type = TypeCombinator::removeNull($nativeType);
        if (!(new ObjectType(\DateTime::class))->isSuperTypeOf($type)->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Column $%s has no type and its property is %s, so Doctrine maps it mutable. Type the property \DateTimeImmutable.',
                $node->getName(),
                $type->describe(VerbosityLevel::typeOnly()),
            ))->identifier('ddd.ormColumnType')->build(),
        ];
    }
}
