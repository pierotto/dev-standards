<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Exception;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids creating a generic SPL exception in the Domain or Application layer. A business error is a
 * named exception, so that the caller can catch exactly that one.
 *
 * @implements Rule<New_>
 */
final class NoGenericExceptionInDomainRule implements Rule
{
    private const array FORBIDDEN_EXCEPTIONS = [
        'RuntimeException',
        'DomainException',
        'LogicException',
        'InvalidArgumentException',
    ];

    public function __construct(
        private readonly CodeLayout $codeLayout,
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
        if (!\in_array($instantiatedClass, self::FORBIDDEN_EXCEPTIONS, true)) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $currentClass = $scope->getClassReflection()->getName();
        if (!$this->codeLayout->isDomainOrApplication($currentClass)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Generic `\\%s` is forbidden in Domain/Application. Create a dedicated domain exception class.',
                $instantiatedClass,
            ))
                ->identifier('ddd.genericExceptionInDomain')
                ->build(),
        ];
    }
}
