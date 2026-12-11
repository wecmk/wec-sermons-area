# WEC Members

WEC Members is a Symfony 7.4 web application for hosting and managing sermons.

## Requirements

### Supported Platforms

- Ubuntu 22.04 / 24.04 LTS (production)
- Linux, macOS, or Windows (local development)

### Runtime Dependencies

- [Composer](https://getcomposer.org/) 2.x
- MariaDB 10.11+ or MySQL 8.0+
- PHP 8.4 with extensions:
  - `ctype`
  - `curl`
  - `gd`
  - `iconv`
  - `intl`
  - `mbstring`
  - `pdo_mysql`
  - `sodium`
  - `xml`
  - `zip`
- [Symfony CLI](https://symfony.com/download) (optional, for local web server)

Frontend assets are managed with Symfony AssetMapper and ImportMap (no Node.js or Yarn required).

### Development Tools

Installed automatically via `composer install`:

- [PHPUnit](https://phpunit.de/) (`composer test`)
- [PHPStan](https://phpstan.org/) (`composer phpstan`)
- [Rector](https://getrector.com/) (`vendor/bin/rector --dry-run`)

## Quick Start

### 1. Start Database

Start your MariaDB/MySQL server and create a local database.

### 2. Configure Settings

Copy `.env` to `.env.local` and configure local overrides (such as `DATABASE_URL`). `.env.local` is gitignored—do not commit secrets to `.env`.

### 3. Install Dependencies & Assets

```shell
composer install
```

### 4. Migrate & Seed Database

Run Doctrine migrations to create the database schema:

```shell
php bin/console doctrine:migrations:migrate
```

Seed initial development data (Bible books, series, etc.):

```shell
php bin/console app:init
```

> Note: `app:init` and `DataFixtures` are registered in `dev` and `test` environments only.

### 5. Start Local Web Server

```shell
symfony serve
```

## Quality Checks

```shell
php bin/console cache:warmup --env=test
composer lint
composer phpstan
composer test
```

> Note: `composer phpstan` requires the `test` container cache (`cache:warmup --env=test`) to exist.

## Cron Jobs (Production)

Run every 30 minutes as the `members` user to proactively refresh Google OAuth2 tokens:

```cron
*/30 * * * * cd /data/web/members.wecmk.org/project && APP_ENV=prod php bin/console app:renewoauth2 >> /data/web/members.wecmk.org/shared/var/log/crontab.log 2>&1
```
