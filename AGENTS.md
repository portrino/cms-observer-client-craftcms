# AGENTS.md

Craft CMS plugin `cms-observer-client` (Composer: `portrino/cms-observer-client-craftcms`).
It collects the site's Craft CMS, PHP and DB versions plus the installed
plugins and pushes them to a CMS Observer instance (a separate Symfony
application, its own repository). The TYPO3 and WordPress counterparts are
`portrino/cms-observer-client-typo3` and `portrino/cms-observer-client-wordpress`;
keep the clients aligned where Craft allows it.

## Support matrix

Craft CMS 5 on PHP 8.2+. Craft 4 is end of life (30.04.2026) and not supported.

- No syntax newer than PHP 8.2: e.g. no `new Foo()->bar()` without parentheses
  (8.4), no typed class constants (8.3). `composer.json` pins
  `config.platform.php` to `8.2.0`.
- Only public Craft API.
- License MIT: the Craft Plugin Store only accepts MIT, Apache-2.0 or the
  Craft license.

## How it works

- `Plugin` (handle `cms-observer-client`) → console command
  `php craft cms-observer-client/push [--dry-run]` (`console\controllers\PushController`,
  Craft sets the console controller namespace itself), run by cron.
- `CraftEnvironment` reads the versions, `Plugins::getAllPluginInfo()` and the
  site base URLs; `ReportBuilder` turns them into the payload without touching
  Craft, so it is unit-testable; `ObserverApiClient` sends it.
- Plugins: every Composer-installed plugin, enabled or not; `name` is the
  handle, `composerName` the package name (the Observer looks it up on
  Packagist). Never send `licenseKey` or other license data.
- The Observer rejects an empty `title`, `version` or `dbVersion` (422), so they
  fall back to the handle, `0.0.0` and `unknown`.
- `dbVersion` is the server version as the DB reports it (keeps the MariaDB
  marker), `dbPlatform` is `mariadb`, `mysql`, `postgresql` or `null`.
- `domains`: hosts of all site base URLs, lowercase, unique, sorted.
- Configuration: the environment variables `CMS_OBSERVER_API_URL` and
  `CMS_OBSERVER_TOKEN` (`App::env()`, so `.env` works). No settings page yet.
- HTTP: https only, 10 s timeout, no redirects (the bearer token must not follow
  one), `Accept: application/json`; success is 202. Any other status throws
  with the `message` (409) or `detail` (422) of the JSON body, the token masked.

## API contract with the Observer

`POST {apiUrl}/api/v1/sites/report`, `Authorization: Bearer <token>`, JSON body:

```json
{
  "coreVersion": "5.12.4", "phpVersion": "8.4.1", "dbVersion": "10.11.9-MariaDB",
  "dbPlatform": "mariadb", "clientVersion": "1.0.0", "applicationContext": "production",
  "domains": ["www.example.com"],
  "packages": [
    {"name": "seomatic", "type": "plugin", "title": "SEOmatic", "version": "5.1.24", "active": true, "composerName": "nystudio107/craft-seomatic"}
  ]
}
```

The site must be created on the Observer with the type `craft` (needs an
Observer with Craft support). Sites update the client late or never, so the
Observer keeps accepting older payloads: add new fields as optional, never
rename or remove one. Coordinate payload changes with the Observer repository
(its `SiteReportRequest` DTO). Ask the user before any breaking change.

## Workflow

DDEV in this repository (PHP 8.2, the lowest supported version; MySQL 8.0).
`ddev start` installs the dev tools into `.Build/`, `ddev install` creates a
fresh Craft 5 instance in `.Build/craft` from scratch (project template
`craftcms/craft`, the plugin required from this repository via a Composer
`path` repository and installed; login `admin` / `Password1!`).
`ddev composer` runs in the plugin, `ddev craft` in the instance
(`CRAFT_CMD_ROOT`). `disable_settings_management` keeps DDEV from writing a
`.env` into the plugin, so `.ddev/config.yaml` sets the `CRAFT_DB_*` variables;
the instance's `.env` must not set them (the template's `.env.example.dev`
would override them).

- `ddev craft cms-observer-client/push --dry-run`
- `ddev composer ci`, `ddev composer test`
- The container reaches the local Observer at `https://cms-observer.ddev.site`
  and its E2E site `https://e2e.cms-observer.ddev.site`
  (`.ddev/docker-compose.cms-observer.yaml`). `ddev install` points
  `.Build/craft/.env` to the E2E site with the fixed token `e2e-craft` of the
  project the Observer's `ddev e2e-reset` creates, so a real push works once
  the Observer runs.
- Run curl and other HTTP probes (the Observer, external APIs) inside the
  container (`ddev exec curl ...`), not on the host.
- CI (`.github/workflows/ci.yml`) mirrors `ddev install` for Craft 5.0
  (with the 5.0 project template, all 5.0 releases need
  `COMPOSER_NO_SECURITY_BLOCKING`) and the latest Craft 5 on MySQL and
  PostgreSQL.

## Testing

Unit tests in `tests/Unit` (PHPUnit 11). `composer ci` runs the static checks
(composer-normalize, audit, dependency analyser, PHP-CS-Fixer with the TYPO3
coding standard, Rector, PHPStan level 8 with `craftcms/phpstan`), `composer fix`
the fixers; tools and configs live in `.Build/` and `Build/`. Fix PHPStan
findings at their cause, no baseline, no ignores. Keep Craft out of the tested classes
(`ReportBuilder` takes plain arrays, `ObserverApiClient` takes a Guzzle client
and an env reader). Every change needs a test that calls the code the way a
caller would.

## Git

Commit subject prefixes `[FEATURE]`, `[TASK]`, `[BUGFIX]`, `[CLEANUP]`
(changes without functional effect), following the TYPO3 commit message rules
(https://docs.typo3.org/m/typo3/guide-contributionworkflow/main/en-us/Appendix/CommitMessage.html):
imperative subject, capitalized after the prefix, under 52 chars if possible,
never over 72; body wrapped at 72 explaining what and why. TYPO3-Core-only
footers (`Resolves:`, `Releases:`, `Change-Id:`) don't apply.
