# Dev standards

One coding standard and one set of architecture rules for layered Symfony applications:

- a PHP CS Fixer configuration
- PHPStan rules for entities, repositories, handlers, the clock, exceptions and templates

## Installation

Requires PHP 8.5.

```bash
composer require --dev pierotto/dev-standards
```

## PHP CS Fixer

`.php-cs-fixer.dist.php` only says which files to check:

```php
<?php

declare(strict_types=1);

use PhpCsFixer\Finder;
use Pierotto\DevStandards\PhpCsFixer\ConfigFactory;

require_once __DIR__ . '/vendor/autoload.php';

return ConfigFactory::create(
    (new Finder())->in([__DIR__ . '/src', __DIR__ . '/tests']),
);
```

The second argument replaces or adds single rules: `ConfigFactory::create($finder, ['strict_param' => false])`.

PhpStorm follows the same rules when its PHP CS Fixer inspection points to this file.

## PHPStan

With `phpstan/extension-installer` the rules are active right after installation. Without it, include `vendor/pierotto/dev-standards/extension.neon`.

Every rule is on. Turn one off by the name in its identifier:

```neon
parameters:
    devStandards:
        rules:
            propertyNameMatchesType: false
```

| Identifier | Forbids |
|---|---|
| `ddd.newEntityOutsideRepository` | `new` of an `#[ORM\Entity]` class outside a `*Repository` or another entity; an `#[ORM\Embeddable]` is a value without an identity and may be created anywhere |
| `ddd.persistInRepositoryCreate` | `persist()` in the `create()` of a repository |
| `ddd.writeMethodsInRepository` | `save`, `delete`, `remove`, `persist` and `flush` declared on a Doctrine repository |
| `ddd.persistFlushInHandler` | `persist()`, `flush()` and `remove()` in an `#[AsMessageHandler]` |
| `ddd.doctrineQueryOutsideRepository` | `createQueryBuilder()`, `getRepository()` and `createQuery()` outside a `*Repository` |
| `ddd.ormColumnType` | a column type written as a string, and mutable date columns |
| `ddd.ormEntityOutsideOrmLayer` | a parameter or return type naming a class from `Infrastructure\Orm\Entity` outside that layer |
| `ddd.ormRepositoryOutsideOrmLayer` | the same for `Infrastructure\Orm\Repository` |
| `ddd.currentTimeOutsideClock` | reading the current time from PHP or the database instead of a `ClockInterface` |
| `ddd.foreignClock` | any use of `Carbon\*`, and `Psr\Clock\*` and `Symfony\Component\Clock\*` in Domain and Application, except an interface that extends `Psr\Clock\ClockInterface`; reported once per class and file |
| `ddd.dateArithmeticOutsideClock` | `modify()`, `add()`, `sub()` and `new \DateInterval` in Domain and Application, except in a `Dto` or `ValueObject`: it cannot be given a clock and works with the date it holds |
| `ddd.genericExceptionInDomain` | creating a generic SPL exception in Domain and Application |
| `ddd.hardcodedUserFacingString` | an HTTP exception whose message does not come from the translator; a `ConstraintViolationListInterface` in its place is allowed |
| `ddd.entityOrServiceInTwigContext` | an entity, a collection or a service in the data of a template, a mail or a PDF, including `render()`, `renderView()`, `renderBlock()` and `renderBlockView()` of a controller extending `AbstractController`; forms and classes from `Dto`, `ValueObject` and `Http\View` are allowed |
| `ddd.propertyNameMatchesType` | an injected property not named after its type |
| `ddd.inlineFqnUsage` | an inline `\App\…` name instead of `use` |

Classes in `App\Tests` are not checked. The layer is read from the namespace, both `App\Order\Domain` and `App\Domain\Order` work.

Other settings:

```neon
parameters:
    devStandards:
        # Root namespace of the application, App by default.
        namespace: Acme
        # Classes that have to follow the real clock, such as the expiry of a cookie or a token.
        realClockClasses:
            - Acme\Security\TicketEncoder
```

To adopt the rules in an existing application, put the current violations into a baseline: `vendor/bin/phpstan analyse --generate-baseline`.
