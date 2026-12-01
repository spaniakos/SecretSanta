# Secret Santa

A self-hosted, passwordless Christmas gift exchange. Laravel 13, English and Greek, mobile-first, SQLite or MySQL.

## Installation

Requirements: PHP 8.3 or later (PHP 8.4 recommended), Composer, PDO SQLite or MySQL, PHP extensions required by Laravel, HTTPS web server and SMTP credentials.

```sh
git clone https://github.com/spaniakos/SecretSanta.git
cd SecretSanta
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set APP_ENV=production, APP_DEBUG=false, APP_URL to the HTTPS origin, SESSION_SECURE_COOKIE=true, and configure MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS and MAIL_SCHEME as appropriate to your SMTP provider. For SQLite use DB_CONNECTION=sqlite and the absolute database path if needed. For MySQL create an empty database and set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.

```sh
php artisan migrate --force
php artisan optimize
```

Serve only public/ through Apache or Nginx. Ensure storage/, bootstrap/cache/ and the SQLite database directory are writable by the application user. Never expose .env or the database. Back up the database and application key securely; preserve the key across deployments. No Node.js, Redis or queue worker is required in production.

## Usage

Enter your email, confirm the emailed link, and create a group. Add participants individually or in batches (name,email per line). When the list is final, close and draw. At least three participants are required; odd and even counts work. Closing permanently freezes the group and the assignments. Each participant can reveal only their own recipient. Organisers can retry invitations.

## Development

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
vendor/bin/phpunit
```

Browser tests use Playwright and Mailpit in CI. See the [CI workflow](.github/workflows/tests.yml) and [requirements](docs/REQUIREMENTS.md).

## Privacy and security

Use HTTPS and a trusted SMTP provider. Magic links are single-use credentials; do not share them. Application administrators with database access can inspect stored assignments. Do not expose application logs or backups. The magic-link URL contains a credential: configure every reverse proxy, web server, CDN, APM and error tracker to redact it; see [secure deployment](docs/SECURE-DEPLOYMENT.md). Use a fresh database for pre-release acceptance testing; this branch includes changes to the initial schema. The application does not require third-party analytics.

## Credits

Powered by [makeasite.gr](https://makeasite.gr). [Fork on GitHub](https://github.com/spaniakos/SecretSanta).

## Licence

AGPL-3.0-only. See LICENSE.

## Hosted instance legal notices

Public bilingual policies are available at /terms, /privacy and /cookies. See secure deployment for mandatory controller, contact, retention and provider configuration before public launch. No analytics, advertising or optional cookies are integrated.
