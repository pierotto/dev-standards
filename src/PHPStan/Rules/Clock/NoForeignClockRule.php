<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\ClassUseFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids Carbon everywhere, a ClockInterface implementation included, and the PSR and Symfony clocks in
 * the Domain and Application layers. Time is read through the project's ClockInterface.
 *
 * An interface may extend the PSR one, that is how the project's ClockInterface is declared.
 *
 * Works on the whole file, so that each class is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoForeignClockRule implements Rule
{
    private const string CARBON_PATTERN = '#^Carbon\\\#i';

    private const string CLOCK_PATTERN = '#^(?:Psr\\\Clock|Symfony\\\Component\\\Clock)\\\#i';

    private const string PSR_CLOCK = 'psr\clock\clockinterface';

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
            if (!$statement instanceof Namespace_) {
                continue;
            }

            $namespace = $statement->name?->toString() . '\\';
            if (!$this->codeLayout->isOwn($namespace)) {
                continue;
            }

            $isDomainOrApplication = $this->codeLayout->isDomainOrApplication($namespace);
            foreach ($this->classUseFinder->findFirst($statement, $this->findPsrClockParents($statement)) as [$name, $line]) {
                $message = match (true) {
                    1 === \preg_match(self::CARBON_PATTERN, $name) => '%s is forbidden, use \DateTimeImmutable and the project\'s ClockInterface.',
                    $isDomainOrApplication && 1 === \preg_match(self::CLOCK_PATTERN, $name) => '%s is forbidden in Domain/Application, use the project\'s ClockInterface.',
                    default => null,
                };

                if (null === $message) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf($message, $name))
                    ->identifier('ddd.foreignClock')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }

    /**
     * @return list<Name> the PSR clock where an interface extends it
     */
    private function findPsrClockParents(Namespace_ $namespace): array
    {
        $parents = [];
        foreach ((new NodeFinder())->findInstanceOf($namespace->stmts, Interface_::class) as $interface) {
            foreach ($interface->extends as $parent) {
                if (self::PSR_CLOCK === $parent->toLowerString()) {
                    $parents[] = $parent;
                }
            }
        }

        return $parents;
    }
}
