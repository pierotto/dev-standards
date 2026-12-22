<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Twig;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Twig\Environment;

/**
 * Forbids handing an entity, a Doctrine collection or a service to a Twig template through
 * `TemplatedEmail::context()` or `Twig\Environment::render()` / `display()`.
 *
 * Mails and PDFs render finished data, the caller resolves translations, formats money and dates
 * and hands over scalars, arrays and Dto / ValueObject instances (`TwigContextTypeAnalyser` holds
 * the exact allow-list). The mail layer itself is left to `NoEntityOrServiceInMailPayloadRule`,
 * which reaches further back into how the context was built.
 *
 * @implements Rule<MethodCall>
 */
final class NoEntityOrServiceInTwigContextRule implements Rule
{
    public function __construct(
        private readonly TwigContextTypeAnalyser $twigContextTypeAnalyser,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if ($scope->isInClass() && $this->twigContextTypeAnalyser->isMailLayerClass($scope->getClassReflection()->getName())) {
            return [];
        }

        $contextArgument = $this->resolveContextArgument($node, $scope);
        if (null === $contextArgument) {
            return [];
        }

        $forbiddenClasses = $this->twigContextTypeAnalyser->findForbiddenClasses($scope->getType($contextArgument));
        if ([] === $forbiddenClasses) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Twig context must not carry %s. A template renders finished data, resolve it in PHP and pass scalars, arrays or a Dto / ValueObject.',
                \implode(', ', $forbiddenClasses),
            ))
                ->identifier('ddd.entityOrServiceInTwigContext')
                ->build(),
        ];
    }

    /**
     * `context()` takes the context first, `render()` and `display()` take the template first.
     */
    private function resolveContextArgument(MethodCall $methodCall, Scope $scope): ?Node\Expr
    {
        \assert($methodCall->name instanceof Identifier);
        $methodName = $methodCall->name->toString();
        $calleeType = $scope->getType($methodCall->var);

        $position = match (true) {
            'context' === $methodName && (new ObjectType(TemplatedEmail::class))->isSuperTypeOf($calleeType)->yes() => 0,
            \in_array($methodName, ['render', 'display'], true) && (new ObjectType(Environment::class))->isSuperTypeOf($calleeType)->yes() => 1,
            default => null,
        };

        if (null === $position) {
            return null;
        }

        return $methodCall->getArgs()[$position]->value ?? null;
    }
}
