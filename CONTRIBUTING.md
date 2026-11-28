# Contributing

Thank you for considering contributing to this project! Every contribution is welcome and helps improve the quality of
the project. To ensure a smooth process and maintain high code quality, please follow the steps below.

## Requirements

- [DDEV](https://ddev.readthedocs.io/en/stable/)

## Preparation

```bash
# Clone repository
git clone https://github.com/portrino/cms-observer-client-craftcms.git
cd cms-observer-client-craftcms

# Start the project with DDEV (installs the Composer dependencies)
ddev start
```

## Run composer scripts

```bash
# Run all composer checks + static code analyzers
ddev composer ci

# Specific CGL/ static code analyzers
ddev composer ci:json:lint
ddev composer ci:php:cs-fixer
ddev composer ci:php:lint
ddev composer ci:php:rector
ddev composer ci:php:stan
ddev composer ci:yaml:lint

# Fix all CGL/ SCA issues
ddev composer fix

# Fix specific CGL/ SCA issues
ddev composer fix:php:cs
ddev composer fix:php:rector
```

## Run tests

```bash
# Run all tests
ddev composer test

# Run unit tests (with code coverage)
ddev composer test:unit
ddev composer test:unit:coverage
```

## Craft CMS Setup

For testing the plugin, install a fresh Craft CMS 5 into `.Build/craft` (the plugin is required from this repository
via a Composer `path` repository and installed):

```bash
# Install Craft CMS (starts from scratch every time)
ddev install

# Run Craft commands in the instance
ddev craft cms-observer-client/push --dry-run
ddev craft plugin/list
```

The instance is reachable at `https://cms-observer-client-craftcms.ddev.site/admin` (`admin` / `Password1!`).

## Push to a local CMS Observer

The instance pushes real reports to the E2E site of a local
[CMS Observer](https://github.com/portrino/cms-observer) without any token to copy: `ddev install` sets the API URL
`https://e2e.cms-observer.ddev.site` and the fixed token of the project the Observer creates for this instance
([list of tokens](https://github.com/portrino/cms-observer/blob/main/CONTRIBUTING.md#run-tests)).

```bash
# Once, in the cms-observer repository (DDEV running): its E2E database with the test projects
ddev e2e-reset

# Here
ddev craft cms-observer-client/push
```

The report shows at `https://e2e.cms-observer.ddev.site` (`e2e@example.test` / `e2e-password`). An instance installed before this setup needs a new `ddev install`; the Observer's `ddev e2e-reset` deletes everything that was reported there.

## Submit a pull request

After completing your work, **open a pull request** and provide a description of your changes. Ideally, your PR
should reference an issue that explains the problem you are addressing.

All mentioned code quality tools will run automatically on every pull request. For more details, see the relevant
[workflows][1].

[1]: .github/workflows
