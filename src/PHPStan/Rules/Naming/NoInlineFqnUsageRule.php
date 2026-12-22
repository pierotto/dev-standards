<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Naming;

use PhpParser\Node;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids an inline fully-qualified name of the project's own class in code, it is imported with `use`.
 * PHP's own classes and functions (`\DateTimeImmutable`, `\sprintf`) are fine.
 *
 * Works on the whole file, because PHPStan does not call a rule for every name: the class in `new`,
 * `instanceof` or `catch` never reaches one.
 *
 * @implements Rule<FileNode>
 */
final class NoInlineFqnUsageRule implements Rule
{
    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $source = \file_get_contents($scope->getFile());
        if (false === $source) {
            return [];
        }

        $errors = [];
        foreach ($node->getNodes() as $statement) {
            if (!$statement instanceof Namespace_ || !$this->codeLayout->isOwn($statement->name?->toString() . '\\')) {
                continue;
            }

            foreach ((new NodeFinder())->findInstanceOf($statement->stmts, FullyQualified::class) as $name) {
                if (!$this->codeLayout->isOwn($name->toString()) || !$this->isWrittenInFull($name, $source)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf("Inline FQN '\\%s', use a 'use' statement instead.", $name->toString()))
                    ->identifier('ddd.inlineFqnUsage')
                    ->line($name->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }

    /**
     * PHPStan resolves an imported short name into the same node, only the source tells them apart.
     */
    private function isWrittenInFull(FullyQualified $name, string $source): bool
    {
        $position = $name->getStartFilePos();

        return $position >= 0 && '\\' === ($source[$position] ?? '');
    }
}
