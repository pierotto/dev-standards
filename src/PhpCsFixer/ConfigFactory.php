<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PhpCsFixer;

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

final class ConfigFactory
{
    private const array RULES = [
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'array_indentation' => true,
        'class_definition' => ['multi_line_extends_each_single_line' => true],
        'concat_space' => ['spacing' => 'one'],
        'declare_strict_types' => true,
        'method_argument_space' => ['on_multiline' => 'ensure_fully_multiline'],
        'modifier_keywords' => ['elements' => ['property', 'method', 'const']],
        'multiline_whitespace_before_semicolons' => true,
        'native_constant_invocation' => true,
        'native_function_invocation' => ['include' => ['@internal']],
        'no_superfluous_phpdoc_tags' => ['allow_mixed' => true, 'remove_inheritdoc' => true],
        'no_unreachable_default_argument_value' => true,
        'no_useless_else' => true,
        'no_useless_return' => true,
        'ordered_imports' => true,
        'php_unit_strict' => false,
        'phpdoc_align' => ['align' => 'left'],
        'phpdoc_order' => true,
        'phpdoc_to_comment' => ['ignored_tags' => ['todo', 'var']],
        'single_line_throw' => false,
        'strict_comparison' => true,
        'strict_param' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
    ];

    /**
     * @param array<string, array<string, mixed>|bool> $overrides rules that replace or extend the shared ones
     */
    public static function create(Finder $finder, array $overrides = []): Config
    {
        $config = new Config();
        $config->setRiskyAllowed(true);
        $config->setRules([...self::RULES, ...$overrides]);
        $config->setFinder($finder);

        return $config;
    }
}
