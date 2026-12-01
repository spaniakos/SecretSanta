# 🎁 SecretSanta

**A little mystery. A lot of Christmas.**

Free, open-source, self-hosted Secret Santa gift exchanges. No passwords, subscriptions, advertisements, analytics or tracking.

![Tests](https://github.com/spaniakos/SecretSanta/actions/workflows/tests.yml/badge.svg)
![Licence](https://img.shields.io/badge/licence-AGPL--3.0-blue)
![Laravel](https://img.shields.io/badge/Laravel-13-red)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777bb4)

Powered by [makeasite.gr](https://makeasite.gr/).

## Features

- Passwordless email authentication with single-use magic links.
- Multiple groups, optional organiser participation, gift budgets and exchange dates.
- Individual and bulk invitations, optional secure shared-link registration, revocation and participant management before the draw.
- Permanent group closure and private, cryptographically random circular assignments for odd or even groups of at least three participants. Every participant gives and receives exactly once; no self-assignment or reciprocal pairs.
- Organiser-only draw integrity verification, participation progress and reminders; organisers cannot view other participants' assignments through the UI.
- Branded HTML emails with embedded artwork, English and Greek interface and emails, responsive layouts and themed error recovery.
- Public bilingual terms, privacy and cookie policies. Essential cookies only, with a dismissible floating notice.
- SQLite or MySQL; no Node.js, Redis or queue worker required at runtime.

## Installation

The committed dependency lock requires PHP 8.4.1 or later; CI verifies PHP 8.4. Install Composer, required PHP extensions (including PDO SQLite or MySQL, mbstring, XML, curl and OpenSSL), and configure an SMTP provider.

```sh
git clone https://github.com/spaniakos/SecretSanta.git
cd SecretSanta
git checkout v1.0.0
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

For a fresh SQLite production installation, edit the existing .env values (keep the generated APP_KEY):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-secret-santa.example
DB_CONNECTION=sqlite
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=your-smtp-host
MAIL_PORT=465
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=santa@example.com
LOG_LEVEL=warning
```

Adjust SMTP encryption and port to your provider. For MySQL, create a dedicated empty database and set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD instead.

```sh
php artisan migrate --force
php artisan optimize
```

Serve **only public/** through Apache or Nginx with HTTPS. Give the application user write access to storage/, bootstrap/cache/ and the SQLite database directory. Protect .env and backups; never regenerate the key on an existing installation. Do not use artisan serve in production.

## How to use

1. Request a magic link and sign in.
2. Create a group and choose whether to participate.
3. Invite people by email or enable optional self-registration and share the generated invitation URL. Edit group details and manage membership while open.
4. Once at least three participants are ready, close and draw. This permanently freezes membership and assignments.
5. Each participant signs in, privately reveals their recipient and explicitly confirms participation.
6. The organiser can verify assignment completeness, remind pending participants and archive the completed group.

Personal login links expire in 30 minutes. A personal request starts a 15-minute per-email cooldown that successful authentication clears immediately. Organiser invitations, resends, draw notifications and reminders last 48 hours and do not impose the personal login cooldown. Independent abuse limits remain active. Shared registration links are revocable and cannot enrol new members after closure.

## Local development and testing

Use a disposable checkout/database, never production data.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
vendor/bin/phpunit
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress --memory-limit=512M
composer audit
```

For local SMTP testing on macOS, install Mailpit with Homebrew and run it on loopback:

```sh
brew install mailpit
mailpit --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
```

Set APP_ENV=local, APP_URL=http://127.0.0.1:8000, SESSION_SECURE_COOKIE=false, MAIL_MAILER=smtp, MAIL_SCHEME=null, MAIL_HOST=127.0.0.1 and MAIL_PORT=1025 in .env. In another terminal run php artisan optimize:clear and php artisan serve --host=127.0.0.1 --port=8000. Open the application on port 8000 and Mailpit on port 8025.

Browser automation requires Node.js and Playwright only in development/CI. See the [CI workflow](.github/workflows/tests.yml), [requirements](docs/REQUIREMENTS.md), [verification matrix](docs/VERIFICATION.md) and [manual acceptance checklist](docs/MANUAL-ACCEPTANCE.md).

## Privacy, security and public deployment

The hosted service processes names, emails, group and assignment records and technical data necessary for operation. No advertising or analytics integrations are included. The essential-cookie notice does not block access. Public policies are available at /terms, /privacy and /cookies.

Before opening a hosted instance to the public, configure LEGAL_OPERATOR, LEGAL_CONTACT, LEGAL_HOSTING, LEGAL_RETENTION and LEGAL_TRANSFERS with accurate deployment-specific information in both languages. Establish retention, deletion and rights-request procedures. Archiving does not erase records, and the software does not automatically purge all expired records. The supplied policies are not a certification of legal compliance.

Protect database access: infrastructure administrators with database access can inspect stored assignments. Redact /login/ and /join/ tokens across all web, proxy, CDN, APM and error logs. Use trusted SMTP, verify real inbox delivery, secure backups and test restoration. See [secure deployment](docs/SECURE-DEPLOYMENT.md) before going live.

## Licence and credits

GNU Affero General Public License v3.0 only ([AGPL-3.0-only](LICENSE)). The software is provided without warranty, subject to applicable law.

Powered by [makeasite.gr](https://makeasite.gr/). [Fork on GitHub](https://github.com/spaniakos/SecretSanta).
