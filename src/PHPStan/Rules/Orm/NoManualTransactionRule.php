<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Orm;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids opening a transaction on the entity manager or the connection. `TransactionInterface::run()` of
 * `pierotto/symfony-core` also cleans up after a failure and a deadlock, which each place would otherwise
 * have to do on its own.
 *
 * @implements Rule<MethodCall>
 */
final class NoManualTransactionRule implements Rule
{
    private const array METHODS = ['wrapintransaction', 'begintransaction', 'transactional'];

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier
            || !\in_array($node->name->toLowerString(), self::METHODS, true)
            || !$this->codeLayout->isInOwnCode($scope)
        ) {
            return [];
        }

        $type = $scope->getType($node->var);
        if (!(new ObjectType(EntityManagerInterface::class))->isSuperTypeOf($type)->yes()
            && !(new ObjectType(Connection::class))->isSuperTypeOf($type)->yes()
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf('`%s()` leaves the cleanup after a failure to this place, use TransactionInterface::run() from pierotto/symfony-core.', $node->name->toString()))
                ->identifier('ddd.manualTransaction')
                ->build(),
        ];
    }
}
