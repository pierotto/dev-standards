<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Test;

use PhpParser\Node;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\ClassUseFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids libraries for tests in the code of the application. They are development dependencies, so a
 * class that needs one does not even load in production.
 *
 * Works on the whole file, so that each class is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoTestLibraryInSourceRule implements Rule
{
    private const string TEST_LIBRARY = '#^(?:PHPUnit|Zenstruck\\\Foundry|Faker|DAMA\\\DoctrineTestBundle|Symfony\\\Bundle\\\FrameworkBundle\\\Test)(?:\\\|$)#i';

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
            if (!$statement instanceof Namespace_ || !$this->codeLayout->isOwn($statement->name?->toString() . '\\')) {
                continue;
            }

            foreach ($this->classUseFinder->findFirst($statement) as [$name, $line]) {
                if (1 !== \preg_match(self::TEST_LIBRARY, $name)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf('%s is a library for tests, move the code that uses it to the tests.', $name))
                    ->identifier('ddd.testLibraryInSource')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
