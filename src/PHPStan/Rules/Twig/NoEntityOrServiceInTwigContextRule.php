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
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Twig\Environment;

/**
 * Forbids handing an entity, a Doctrine collection or a service to a Twig template through
 * `TemplatedEmail::context()`, `Twig\Environment::render()` / `display()` or the `render*()` methods
 * of a controller extending `AbstractController`.
 *
 * Pages, mails and PDFs render finished data, the caller resolves translations, formats money and
 * dates and hands over scalars, arrays and Dto / ValueObject / Http\View instances
 * (`TwigContextTypeAnalyser` holds the exact allow-list). The mail layer itself is left to
 * `NoEntityOrServiceInMailPayloadRule`, which reaches further back into how the context was built.
 *
 * @implements Rule<MethodCall>
 */
final class NoEntityOrServiceInTwigContextRule implements Rule
{
    /** Position and name of the parameter with the data, by class and method. */
    private const array CONTEXT_PARAMETERS = [
        TemplatedEmail::class => [
            'context' => [0, 'context'],
        ],
        Environment::class => [
            'render' => [1, 'context'],
            'display' => [1, 'context'],
        ],
        AbstractController::class => [
            'render' => [1, 'parameters'],
            'renderView' => [1, 'parameters'],
            'renderBlock' => [2, 'parameters'],
            'renderBlockView' => [2, 'parameters'],
        ],
    ];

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

    private function resolveContextArgument(MethodCall $methodCall, Scope $scope): ?Node\Expr
    {
        \assert($methodCall->name instanceof Identifier);
        $methodName = $methodCall->name->toString();
        $calleeType = $scope->getType($methodCall->var);

        foreach (self::CONTEXT_PARAMETERS as $className => $methods) {
            if (isset($methods[$methodName]) && (new ObjectType($className))->isSuperTypeOf($calleeType)->yes()) {
                return $this->findArgument($methodCall, ...$methods[$methodName]);
            }
        }

        return null;
    }

    private function findArgument(MethodCall $methodCall, int $position, string $name): ?Node\Expr
    {
        foreach ($methodCall->getArgs() as $index => $argument) {
            if (null === $argument->name ? $index === $position : $argument->name->toString() === $name) {
                return $argument->value;
            }
        }

        return null;
    }
}
