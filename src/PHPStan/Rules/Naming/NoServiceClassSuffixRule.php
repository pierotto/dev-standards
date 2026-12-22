<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Naming;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * Forbids class names ending with the `Service` suffix. The suffix says nothing about what the
 * class does; name the job instead (`*Provider`, `*Resolver`, `*Mapper`, `*Factory`, `*UseCase`).
 *
 * @implements Rule<InClassNode>
 */
final class NoServiceClassSuffixRule implements Rule
{
    private const string SERVICE_SUFFIX_PATTERN = '#Service$#';

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return list<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $className = $classReflection->getName();

        if (!$this->codeLayout->isOwn($className)) {
            return [];
        }

        if ($classReflection->isAnonymous()) {
            return [];
        }

        if ($classReflection->isInterface() || $classReflection->isTrait() || $classReflection->isEnum()) {
            return [];
        }

        $shortName = $classReflection->getNativeReflection()->getShortName();
        if (1 !== \preg_match(self::SERVICE_SUFFIX_PATTERN, $shortName)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                'Class %s has forbidden \'Service\' suffix, name its job instead (*Provider, *Resolver, *Mapper, *Factory, *UseCase).',
                $className,
            ))
                ->identifier('ddd.serviceClassNameSuffix')
                ->build(),
        ];
    }
}
