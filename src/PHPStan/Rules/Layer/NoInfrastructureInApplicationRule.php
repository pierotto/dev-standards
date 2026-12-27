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
use Pierotto\DevStandards\PHPStan\MessageHandlerDetector;

/**
 * Forbids Infrastructure in the Application layer, which depends on interfaces from Domain.
 *
 * A message handler connects the layers, and a fetcher and a mapper put the data of a page together,
 * so these three may use it.
 *
 * Works on the whole file, so that each class is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoInfrastructureInApplicationRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
        private readonly ClassUseFinder $classUseFinder,
        private readonly MessageHandlerDetector $messageHandlerDetector,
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
            if (!$statement instanceof Namespace_ || !$this->isChecked($statement)) {
                continue;
            }

            foreach ($this->classUseFinder->findFirst($statement) as [$name, $line]) {
                if (CodeLayout::INFRASTRUCTURE !== $this->codeLayout->findLayer($name)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf('%s is forbidden in Application, depend on an interface from Domain or Application.', $name))
                    ->identifier('ddd.infrastructureInApplication')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }

    private function isChecked(Namespace_ $statement): bool
    {
        $namespace = $statement->name?->toString() . '\\';

        return CodeLayout::APPLICATION === $this->codeLayout->findLayer($namespace)
            && !$this->codeLayout->isInApplicationFolder($namespace, 'Fetcher', 'Mapper')
            && !$this->messageHandlerDetector->containsMessageHandler($statement);
    }
}
