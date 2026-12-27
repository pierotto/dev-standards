<?php

declare(strict_types=1);

use PHPStan\ExtensionInstaller\GeneratedConfig;
use PHPStan\Rules\BooleansInConditions\BooleanRuleHelper;

// PHPStan refuses a file included twice. phpstan/extension-installer includes phpstan-strict-rules on its
// own, so this package does it only where the installer does not.
$extensions = \class_exists(GeneratedConfig::class) ? GeneratedConfig::EXTENSIONS : [];
if (\is_array($extensions) && isset($extensions['phpstan/phpstan-strict-rules'])) {
    return [];
}

// Composer\InstalledVersions answers for the PHPStan phar here, so the package is found by its class.
// @phpstan-ignore phpstanApi.classConstant
$class = new ReflectionClass(BooleanRuleHelper::class);

return ['includes' => [\dirname((string) $class->getFileName(), 4) . '/rules.neon']];
