# CMS Observer Client for Craft CMS

Reports the site's Craft CMS, PHP and database versions plus all installed
plugins to a [CMS Observer](https://github.com/portrino/cms-observer) instance,
which rates them against public release and security data.

Craft CMS 5, PHP 8.2+. Needs a CMS Observer with Craft CMS support.

## Installation

```bash
composer require portrino/cms-observer-client-craftcms
php craft plugin/install cms-observer-client
```

## Configuration

Create the project on the Observer with the type Craft CMS, then set its URL
and the project's token as environment variables, e.g. in `.env`:

```bash
CMS_OBSERVER_API_URL=https://observer.example.com
CMS_OBSERVER_TOKEN=...
```

Use a token per environment: the Observer rejects reports from domains that
don't match the project's URL, e.g. a staging copy with the production token.

## Usage

Send the report once a day, e.g. by cron:

```bash
php craft cms-observer-client/push
```

`--dry-run` prints the report instead of sending it.

## License

MIT, see [LICENSE.md](LICENSE.md).
