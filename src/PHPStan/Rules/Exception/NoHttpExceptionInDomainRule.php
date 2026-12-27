<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Exception;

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
 * Forbids the HTTP exceptions of Symfony in Domain and Application. Both throw an exception of their
 * own, and the code that knows about HTTP translates it: a message handler, a provider or a controller.
 *
 * Works on the whole file, so that each class is reported once, on its import or its first use.
 *
 * @implements Rule<FileNode>
 */
final class NoHttpExceptionInDomainRule implements Rule
{
    private const string HTTP_EXCEPTION = '#^Symfony\\\Component\\\HttpKernel\\\Exception\\\#i';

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
            if (!$statement instanceof Namespace_
                || !$this->codeLayout->isDomainOrApplication($statement->name?->toString() . '\\')
                || $this->messageHandlerDetector->containsMessageHandler($statement)
            ) {
                continue;
            }

            foreach ($this->classUseFinder->findFirst($statement) as [$name, $line]) {
                if (1 !== \preg_match(self::HTTP_EXCEPTION, $name)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf('%s is forbidden in Domain/Application, throw a domain exception and translate it to HTTP in the message handler.', $name))
                    ->identifier('ddd.httpExceptionInDomain')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
