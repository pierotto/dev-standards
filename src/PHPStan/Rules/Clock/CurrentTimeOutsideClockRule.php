<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan\Rules\Clock;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Pierotto\DevStandards\PHPStan\CodeLayout;

/**
 * The current time is read through the project's ClockInterface only, so that a test can freeze it.
 * Implementations of a `ClockInterface` are the one place that reads the real clock.
 *
 * Parsing a supplied value is allowed: `new \DateTimeImmutable($value)` and `strtotime($value)` pass.
 * A literal without a date ('now', '+1 day', '12:00') takes the date from the real clock and does not
 * pass, and neither does a shift composed with a variable ("-{$hours} hours"), createFromFormat() whose format leaves fields out without resetting them ("!"
 * or "|"), or a query that asks the database for its clock (NOW(), CURRENT_DATE, …).
 *
 * `microtime()` and `hrtime()` measure a duration, not calendar time, and are allowed.
 *
 * @implements Rule<Node>
 */
final class CurrentTimeOutsideClockRule implements Rule
{
    /**
     * Function name => the number of arguments from which it no longer fills anything from "now".
     */
    private const array FUNCTIONS = [
        'time' => \PHP_INT_MAX,
        'date' => 2,
        'gmdate' => 2,
        'idate' => 2,
        'getdate' => 1,
        'localtime' => 1,
        'mktime' => 6,
        'gmmktime' => 6,
    ];

    private const array DATE_CLASSES = ['datetime', 'datetimeimmutable'];

    private const array DATE_FUNCTIONS = ['strtotime', 'date_create', 'date_create_immutable'];

    private const array FROM_FORMAT_FUNCTIONS = ['date_create_from_format', 'date_create_immutable_from_format'];

    private const string SQL_CLOCK_PATTERN = '/\b(CURRENT_DATE|CURRENT_TIME|CURRENT_TIMESTAMP|UTC_DATE|UTC_TIME|UTC_TIMESTAMP|LOCALTIME|LOCALTIMESTAMP)\b|\b(NOW|CURDATE|CURTIME|SYSDATE)\s*\(\s*(?:\d+\s*)?\)/i';

    /**
     * A shift at the very start of the text. After a value of an unknown content it moves that value.
     */
    private const string RELATIVE_PATTERN = '/^\s*(?:[+-].*|\d+\s*)(?<![a-z])(?:msec|millisecond|ms|usec|microsecond|sec|second|min|minute|hour|day|weekday|week|fortnight|month|year)s?\b/is';

    private const string UNKNOWN_PART = '?';

    /**
     * @param list<string> $allowedClasses classes that have to follow the real clock
     */
    public function __construct(
        private readonly array $allowedClasses,
        private readonly CodeLayout $codeLayout,
    ) {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $call = $this->describeCurrentTimeRead($node, $scope);
        if (null === $call) {
            return [];
        }

        if ($this->codeLayout->isInTest($scope) || $this->codeLayout->isInClock($scope) || $this->isAllowedClass($scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                '%s reads the current time behind the clock. Inject ClockInterface and use now(), or pin the format with "!".',
                $call,
            ))->identifier('ddd.currentTimeOutsideClock')->build(),
        ];
    }

    private function isAllowedClass(Scope $scope): bool
    {
        return $scope->isInClass() && \in_array($scope->getClassReflection()->getName(), $this->allowedClasses, true);
    }

    private function describeCurrentTimeRead(Node $node, Scope $scope): ?string
    {
        if ($node instanceof String_ || $node instanceof InterpolatedString) {
            return $this->describeSqlClock($node);
        }

        if ($node instanceof New_ && $node->class instanceof Node\Name) {
            $class = $scope->resolveName($node->class);

            return \in_array(\strtolower($class), self::DATE_CLASSES, true) && $this->parsesToNow($node, $scope)
                ? \sprintf('new \%s()', $class)
                : null;
        }

        if ($node instanceof StaticCall && $node->class instanceof Node\Name && $node->name instanceof Identifier) {
            $class = $scope->resolveName($node->class);
            $isCreateFromFormat = \in_array(\strtolower($class), self::DATE_CLASSES, true) && 'createfromformat' === \strtolower($node->name->toString());

            return $isCreateFromFormat && $this->formatFillsFromNow($node, $scope) ? \sprintf('\%s::createFromFormat() without "!" or "|"', $class) : null;
        }

        if (!$node instanceof FuncCall || !$node->name instanceof Node\Name || $node->isFirstClassCallable()) {
            return null;
        }

        $function = \strtolower($node->name->toString());

        if (\in_array($function, self::FROM_FORMAT_FUNCTIONS, true)) {
            return $this->formatFillsFromNow($node, $scope) ? $function . '() without "!" or "|"' : null;
        }

        if (isset(self::FUNCTIONS[$function])) {
            return \count($node->getArgs()) < self::FUNCTIONS[$function] ? $function . '()' : null;
        }

        if (\in_array($function, self::DATE_FUNCTIONS, true)) {
            $hasBaseTimestamp = 'strtotime' === $function && \count($node->getArgs()) >= 2;

            return !$hasBaseTimestamp && $this->parsesToNow($node, $scope) ? $function . '()' : null;
        }

        return null;
    }

    private function describeSqlClock(String_|InterpolatedString $node): ?string
    {
        $parts = $node instanceof String_ ? [$node->value] : \array_map(
            static fn (Node $part): string => $part instanceof InterpolatedStringPart ? $part->value : ' ',
            $node->parts,
        );

        if (1 !== \preg_match(self::SQL_CLOCK_PATTERN, \implode('', $parts), $match)) {
            return null;
        }

        return \sprintf('The query function %s()', \strtoupper('' !== $match[1] ? $match[1] : $match[2]));
    }

    /**
     * createFromFormat() fills every field its format leaves out from the real clock, unless the
     * format resets them with "!" or "|". A format the rule cannot read is treated as filling.
     */
    private function formatFillsFromNow(CallLike $node, Scope $scope): bool
    {
        if ($node->isFirstClassCallable() || [] === $node->getArgs()) {
            return false;
        }

        $format = $node->getArgs()[0]->value;
        if ($format instanceof Concat && $format->left instanceof String_ && \str_starts_with($format->left->value, '!')) {
            return false;
        }

        $constantStrings = $scope->getType($format)->getConstantStrings();
        if ([] === $constantStrings) {
            return true;
        }

        foreach ($constantStrings as $constantString) {
            if (!\str_contains($constantString->getValue(), '!') && !\str_contains($constantString->getValue(), '|')) {
                return true;
            }
        }

        return false;
    }

    private function parsesToNow(CallLike $node, Scope $scope): bool
    {
        if ($node->isFirstClassCallable()) {
            return false;
        }

        $args = $node->getArgs();
        if ([] === $args) {
            return true;
        }

        $constantStrings = $scope->getType($args[0]->value)->getConstantStrings();
        if ([] === $constantStrings) {
            return 1 === \preg_match(self::RELATIVE_PATTERN, $this->composeSample($args[0]->value, $scope));
        }

        foreach ($constantStrings as $constantString) {
            if (false === \date_parse($constantString->getValue())['year']) {
                return true;
            }
        }

        return false;
    }

    /**
     * An example of the composed text: a number stands for any number.
     */
    private function composeSample(Expr $expression, Scope $scope): string
    {
        if ($expression instanceof Concat) {
            return $this->composeSample($expression->left, $scope) . $this->composeSample($expression->right, $scope);
        }

        if ($expression instanceof InterpolatedString) {
            return \implode('', \array_map(
                fn (Expr|InterpolatedStringPart $part): string => $part instanceof InterpolatedStringPart ? $part->value : $this->composeSample($part, $scope),
                $expression->parts,
            ));
        }

        $type = $scope->getType($expression);
        $constantStrings = $type->toString()->getConstantStrings();

        return match (true) {
            [] !== $constantStrings => $constantStrings[0]->getValue(),
            $type->isInteger()->yes(), $type->isNumericString()->yes() => '1',
            default => self::UNKNOWN_PART,
        };
    }
}
