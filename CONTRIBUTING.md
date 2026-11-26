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

To send a real report to a local CMS Observer at `https://cms-observer.ddev.site`, register a site of the type `craft`
there and set its token as `CMS_OBSERVER_TOKEN` in `.Build/craft/.env`.

## Submit a pull request

After completing your work, **open a pull request** and provide a description of your changes. Ideally, your PR
should reference an issue that explains the problem you are addressing.

All mentioned code quality tools will run automatically on every pull request. For more details, see the relevant
[workflows][1].

[1]: .github/workflows
