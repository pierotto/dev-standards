<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Layer;

use PhpParser\Node;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\ClassUseFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids Application and Infrastructure in the Domain layer. The domain is what the other layers are
 * built on, so it declares an interface for whatever it needs from them.
 *
 * Works on the whole file, so that each class is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoOuterLayerInDomainRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly ClassUseFinder $classUseFinder,
    ) {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach ($node->getNodes() as $statement) {
            if (!$statement instanceof Namespace_ || CodeLayout::DOMAIN !== $this->codeLayout->findLayer($statement->name?->toString() . '\\')) {
                continue;
            }

            foreach ($this->classUseFinder->findFirst($statement) as [$name, $line]) {
                if (!\in_array($this->codeLayout->findLayer($name), [CodeLayout::APPLICATION, CodeLayout::INFRASTRUCTURE], true)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf('%s is forbidden in Domain, declare an interface in Domain and implement it in the outer layer.', $name))
                    ->identifier('ddd.outerLayerInDomain')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
