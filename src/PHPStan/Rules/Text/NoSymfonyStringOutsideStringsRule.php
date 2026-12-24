<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Text;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\ClassUseFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids symfony/string everywhere but in the `Strings` of pierotto/symfony-core, so that a text is
 * trimmed, cut and turned into a slug the same way in the whole application.
 *
 * Works on the whole file, so that each class or function is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoSymfonyStringOutsideStringsRule implements Rule
{
    private const string SYMFONY_STRING = '#^Symfony\\\Component\\\String\\\#i';

    private const string STRINGS = 'Pierotto\SymfonyCore\Domain\Utils\Strings';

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
            if (!$statement instanceof Namespace_ || !$this->codeLayout->isOwn($statement->name?->toString() . '\\') || $this->declaresStrings($statement)) {
                continue;
            }

            foreach ($this->classUseFinder->findFirst($statement) as [$name, $line]) {
                if (1 !== \preg_match(self::SYMFONY_STRING, $name)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf('%s is forbidden, use %s of pierotto/symfony-core.', $name, self::STRINGS))
                    ->identifier('ddd.symfonyStringOutsideStrings')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }

    private function declaresStrings(Namespace_ $namespace): bool
    {
        return \array_any(
            $namespace->stmts,
            static fn (Node $statement): bool => $statement instanceof Class_ && self::STRINGS === $statement->namespacedName?->toString(),
        );
    }
}
