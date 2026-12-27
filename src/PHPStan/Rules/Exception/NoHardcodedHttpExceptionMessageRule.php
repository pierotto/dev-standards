<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Exception;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Pierotto\DevStandards\PHPStan\ArgumentFinder;
use Pierotto\DevStandards\PHPStan\CodeLayout;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * The message of an HTTP exception reaches the user, so it has to come from the translator. Accepts
 * only a method call other than `getMessage()` (`$this->translator->trans(...)`); a literal, an
 * interpolated or concatenated string and `$e->getMessage()` would leak a developer's text.
 * A list of violations in place of the message is accepted too.
 *
 * @implements Rule<New_>
 */
final class NoHardcodedHttpExceptionMessageRule implements Rule
{
    /**
     * Exceptions explicitly listed by the rule spec. The FQCN is resolved through
     * PHPStan's ObjectType subtype check too, which catches custom subclasses and
     * use-aliases.
     *
     * @var list<class-string<\Throwable>>
     */
    private const array TARGET_EXCEPTIONS = [
        NotFoundHttpException::class,
        BadRequestHttpException::class,
        UnprocessableEntityHttpException::class,
        AccessDeniedHttpException::class,
        UnauthorizedHttpException::class,
        ConflictHttpException::class,
        TooManyRequestsHttpException::class,
    ];

    /**
     * Exceptions whose first constructor argument is NOT the user-facing message
     * (challenge header, retry-after seconds, …). For these the message is args[1].
     * Matched by subtype, so custom subclasses inherit the shifted index.
     *
     * @var list<class-string<\Throwable>>
     */
    private const array MESSAGE_AT_ARG_1 = [
        UnauthorizedHttpException::class,
        TooManyRequestsHttpException::class,
    ];

    /**
     * Same shifted message index, but matched on the exact class only. The base
     * HttpException takes the status code first; its subclasses hardcode the status
     * and take the message first, so this must never be matched by subtype.
     *
     * @var list<class-string<\Throwable>>
     */
    private const array MESSAGE_AT_ARG_1_EXACT = [
        HttpException::class,
    ];

    private const string MESSAGE_PARAMETER = 'message';

    public function __construct(
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return New_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Node\Name) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $currentClass = $scope->getClassReflection()->getName();
        if (!$this->codeLayout->isOwn($currentClass)) {
            return [];
        }

        $instantiatedClass = $scope->resolveName($node->class);
        if (!$this->isHttpExceptionClass($instantiatedClass)) {
            return [];
        }

        $argExpr = $this->findMessage($node, $instantiatedClass);
        if (null === $argExpr || $this->isViolationList($scope->getType($argExpr))) {
            return [];
        }

        // Primary rule: accept ONLY a MethodCall whose method name is not `getMessage`.
        // That matches the intended shape `$this->translator->trans(...)` /
        // `$translator->trans(...)`. Anything else (string literal, Encapsed, Concat, FuncCall
        // like `\sprintf(...)`, StaticCall, raw variable, null etc.) is rejected.
        if ($argExpr instanceof MethodCall) {
            if ($argExpr->name instanceof Node\Identifier
                && 'getMessage' === $argExpr->name->toString()
            ) {
                return [$this->buildError($instantiatedClass)];
            }

            return [];
        }

        return [$this->buildError($instantiatedClass)];
    }

    private function findMessage(New_ $new, string $fqcn): ?Node\Expr
    {
        $position = $this->messageArgIndex($fqcn);

        return ArgumentFinder::find($new->args, $position, $this->messageParameterName($fqcn, $position));
    }

    /**
     * An exception with a constructor of its own may call the message differently.
     */
    private function messageParameterName(string $fqcn, int $position): string
    {
        $classReflection = (new ObjectType($fqcn))->getClassReflection();
        if (null === $classReflection || !$classReflection->hasConstructor()) {
            return self::MESSAGE_PARAMETER;
        }

        $names = \array_map(
            static fn (ParameterReflection $parameter): string => $parameter->getName(),
            $classReflection->getConstructor()->getVariants()[0]->getParameters(),
        );

        return \in_array(self::MESSAGE_PARAMETER, $names, true)
            ? self::MESSAGE_PARAMETER
            : $names[$position] ?? self::MESSAGE_PARAMETER;
    }

    /**
     * The texts of violations are translated by the validator.
     */
    private function isViolationList(Type $type): bool
    {
        return (new ObjectType(ConstraintViolationListInterface::class))->isSuperTypeOf($type)->yes();
    }

    private function messageArgIndex(string $fqcn): int
    {
        if (\in_array($fqcn, self::MESSAGE_AT_ARG_1_EXACT, true)) {
            return 1;
        }

        if (\in_array($fqcn, self::MESSAGE_AT_ARG_1, true)) {
            return 1;
        }

        $instantiatedType = new ObjectType($fqcn);
        foreach (self::MESSAGE_AT_ARG_1 as $specialException) {
            if ((new ObjectType($specialException))->isSuperTypeOf($instantiatedType)->yes()) {
                return 1;
            }
        }

        return 0;
    }

    private function isHttpExceptionClass(string $fqcn): bool
    {
        if (\in_array($fqcn, self::TARGET_EXCEPTIONS, true)) {
            return true;
        }

        $instantiatedType = new ObjectType($fqcn);
        $httpExceptionInterfaceType = new ObjectType(HttpExceptionInterface::class);

        return $httpExceptionInterfaceType->isSuperTypeOf($instantiatedType)->yes();
    }

    private function buildError(string $exceptionFqcn): IdentifierRuleError
    {
        $shortName = \substr((string) \strrchr('\\' . $exceptionFqcn, '\\'), 1);

        return RuleErrorBuilder::message(\sprintf(
            'HTTP exception \'%s\' must receive a translated message (TranslatorInterface::trans(...)), not a literal or $e->getMessage(), user-facing text must go through translator.',
            $shortName,
        ))
            ->identifier('ddd.hardcodedUserFacingString')
            ->build();
    }
}
