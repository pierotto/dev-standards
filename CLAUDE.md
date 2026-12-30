# dev-standards

Public Composer package with the shared PHP CS Fixer configuration, PHPStan rules and test helpers. Rules and settings are described in `README.md`: every change of them belongs there too.

## Rules

- The repository is public. Never mention the projects that use the package, their clients or their problems, in code, tests, commits, issues or PRs.
- A PHPStan rule recognises a class by what it is (an attribute, a parent, an interface) and falls back to its name or namespace only where nothing else tells.
- Every rule can be turned off in `extension.neon` and its identifier is `ddd.<name of the setting>`.
- Every rule has a fixture in `tests/PHPStan/Fixture` with both forbidden and allowed code. `// error` marks the lines it must report.
- A new or stricter rule breaks the build of the projects, so it is a minor version with a note on what to change.

## Commands

CI runs the tests, PHPStan and the coding standard on every pull request. Run them locally before opening one; PHP runs in Docker only:

```bash
docker build -t dev-standards-php .
docker run --rm -v "$PWD":/app dev-standards-php composer update
docker run --rm -v "$PWD":/app dev-standards-php composer test
docker run --rm -v "$PWD":/app dev-standards-php composer phpstan
docker run --rm -v "$PWD":/app dev-standards-php composer cs-fix
```

The tests of `TestDatabaseLock` are skipped without a MariaDB server. To run them:

```bash
docker network create dev-standards
docker run -d --name dev-standards-database --network dev-standards -e MARIADB_ROOT_PASSWORD=secret+word mariadb:11.8
docker run --rm --network dev-standards -e TEST_DATABASE_SERVER_URL=mysql://root:secret+word@dev-standards-database -v "$PWD":/app dev-standards-php composer test
docker rm -f dev-standards-database && docker network rm dev-standards
```
