<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Twig;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids collecting an entity, a Doctrine collection or a service into an array built by the
 * mail / PDF layer.
 *
 * `NoEntityOrServiceInTwigContextRule` guards the `context()` and `render()` call itself, but a
 * context is usually assembled one or two calls earlier, in a `*ContextFactory` or a `*Mailer`,
 * and handed on as `array<string, mixed>`, where phpstan can no longer see what is inside. Every
 * array literal in those namespaces is therefore treated as template data.
 *
 * @implements Rule<Array_>
 */
final class NoEntityOrServiceInMailPayloadRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly TwigContextTypeAnalyser $twigContextTypeAnalyser,
    ) {
    }

    public function getNodeType(): string
    {
        return Array_::class;
    }

    /**
     * @return list<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->codeLayout->isInTest($scope)) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        if (!$this->twigContextTypeAnalyser->isMailLayerClass($scope->getClassReflection()->getName())) {
            return [];
        }

        $forbiddenClasses = $this->twigContextTypeAnalyser->findForbiddenClasses($scope->getType($node));
        if ([] === $forbiddenClasses) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Mail and PDF data must not carry %s. Resolve it here and collect scalars, arrays or a Dto / ValueObject for the template.',
                \implode(', ', $forbiddenClasses),
            ))
                ->identifier('ddd.entityOrServiceInTwigContext')
                ->build(),
        ];
    }
}
