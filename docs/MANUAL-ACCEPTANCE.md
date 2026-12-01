# SecretSanta v1.0 — frozen manual acceptance protocol

Use the exact approved candidate SHA after both standard CI workflows and the acceptance rehearsal pass (9/9 checks). Record its full SHA, environment, date, tester, and PASS/FAIL/BLOCKED for each test. Use disposable data only. Do not merge or publish a final release until every mandatory test passes.

## 1. Prepare a clean environment

Debian 13 with PHP 8.4 packages available is the reference environment. For other distributions install equivalent packages. Run as a non-root application user after installing dependencies.

```sh
sudo apt update
sudo apt install -y git composer curl unzip sqlite3 php8.4-cli php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-sqlite3 php8.4-mysql php8.4-intl
php -v
composer --version
git clone https://github.com/spaniakos/SecretSanta.git
cd SecretSanta
git checkout feature/v1-foundation
git pull --ff-only
git rev-parse HEAD
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan migrate:status
```

Record the SHA and compare it with the approved candidate. Do not pull updates during acceptance. Use a fresh clone and fresh database. Never run migrate:fresh against real data.

Download the appropriate Mailpit binary from https://github.com/axllent/mailpit/releases, verify the release checksum if provided, extract and run in a separate terminal:

```sh
./mailpit --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
```

Edit .env (retain APP_KEY):

```ini
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_SCHEME=null
MAIL_FROM_ADDRESS=santa@example.com
SESSION_DRIVER=database
SESSION_LIFETIME=43200
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

```sh
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

From another terminal:

```sh
curl -fsS http://127.0.0.1:8000/up
```

If using a remote test VM, forward both ports over SSH (replace user and host):

```sh
ssh -N -L 8000:127.0.0.1:8000 -L 8025:127.0.0.1:8025 user@host
```

Open http://127.0.0.1:8000 and http://127.0.0.1:8025. Keep Mailpit private. Use separate browser profiles for owner and participants. Addresses such as owner@example.com, alice@example.com, bob@example.com, carol@example.com, dave@example.com, outsider@example.com are synthetic and captured locally.

## 2. Functional acceptance

Mark each test PASS only if the expected result occurs. Record exact reproduction steps and screenshots for failures, redacting credentials and assignments. All rows mandatory.

| ID | Procedure | Expected |
|---|---|---|
| A01 | Complete installation above with no-dev | No Node/Redis/worker required; migrations and health succeed |
| A02 | Open home page and inspect browser network | Local assets load, no third-party tracking |
| B01 | Request link for owner@example.com | Generic success notice, one email in Mailpit |
| B02 | Open link in fresh profile; do not confirm | Confirmation only; private dashboard still inaccessible |
| B03 | Confirm link | Dashboard opens; user authenticated |
| B04 | Sign out, open same link and confirm | 410; no session |
| B05 | Request new link, wait over 30 minutes, confirm | 410; no session |
| B06 | Submit malformed email | Validation error; no email |
| B07 | Request same address four times within 15 minutes using a fresh test address | Exactly one email, generic response; respect IP limits |
| B08 | Authenticate successfully, sign out and request another link immediately; repeat five times within IP limit | Each successful login clears the address cooldown; each new request sends one email |
| B09 | Open a fresh login link without confirming, request another, then retry after 15 minutes | GET does not reset cooldown; new email allowed after 15 minutes |
| B10 | Inspect login, draw and reminder emails in Mailpit | HTML layout, embedded logo, working CTA, sponsor and GitHub links; no remote image requests |
| B11 | Inspect organiser invitation, draw and reminder emails | Each states 48 hours; personal login states 30 minutes |
| B12 | Use an invitation after 24 or 47 hours, then replay it; separately test after 48 hours | Valid until expiry or first successful use; themed recovery afterward |
| B13 | Request own login immediately after receiving organiser invitation | Login request sends independently of organiser notification |
| B14 | Visit invalid URL, forbidden group, expired link and trigger throttling | Christmas-themed 404, 403, 410 and 429 pages with correct status and recovery |
| C01 | Create a group named Odd Party with description, budget 25.00 and date | Values displayed correctly |
| C02 | Leave participation enabled, enter Alex as display name | Alex listed; owner's email not shown |
| C03 | Create separate Even Party, omit budget/date | Successful independent group |
| C04 | Create Observer Party, disable participation | Owner not on participant list |
| C05 | Attempt blank name or description | Rejected |
| D01 | In Odd Party add Alice and Bob separately | Both added and emailed |
| D02 | Add Alice again with upper-case email | Rejected; count unchanged |
| D03 | In Even Party use bulk input Carol,carol@example.com then Dave,dave@example.com then Alice,alice@example.com on separate lines | Three added atomically, each emailed |
| D04 | Submit bulk containing one new address and one existing address | Entire batch rejected |
| D05 | Submit malformed CSV line | Rejected, no additions |
| D06 | Resend Alice invitation | New link arrives |
| D07 | Open participant invitation in separate profile | Correct account and relevant groups |
| D09 | Enable sharing, copy generated URL, open in new profile and authenticate | Explicit join page, no automatic membership |
| D10 | Join with name, repeat join | Exactly one membership |
| D11 | Remove participant and retry link | Denied until owner manually re-adds |
| D12 | Regenerate link, try old link | Old link rejected |
| D13 | Disable registration | Link revoked; existing members retain access |
| D14 | Edit group and member name; participant leaves; owner opts out and back in | Changes allowed only while open |
| D15 | Delete disposable open group with confirmation | Group removed; closed group cannot be deleted |
| D16 | Share regular group URL with existing participant without session | Magic login returns to original group |
| D17 | Open invitation after closure as member and outsider | Existing member redirected; outsider denied |
| D08 | As participant inspect group controls | No add, resend, close, archive or removal controls |
| E01 | Attempt close Observer Party with fewer than three members | Close unavailable or rejected |
| E02 | Close Odd Party after checking confirmation | Exactly three participants; group closed |
| E03 | Close Even Party | Four participants; group closed |
| E04 | Add three participants to Observer Party, then close | Owner manages but cannot reveal |
| E05 | Create a separate five-member group and close | Odd count supported |
| E06 | Reload closed group and inspect controls | No add, edit, remove, reopen or redraw |
| E07 | Reveal and revisit after logout/login | Same recipient |
| E08 | Archive a closed group | Moves to archived section; remains accessible |
| E09 | As organiser click Verify draw on closed and archived groups | Aggregate success with exact participant count, no pairings or changes |
| E10 | As ordinary participant inspect same group | No Verify draw button; direct POST denied |
| E11 | Reveal then explicitly confirm in each participant profile | Confirmation persists; owner sees status, not pairings |
| E12 | Before all confirmations, remind unconfirmed participants | Only pending participants receive new links; immediate repeat blocked for 15 minutes |
| E13 | Count draw-completion emails separately from invitations | Exactly one draw email per member; no extra emails when verifying or repeating closure |
| E14 | Open draw email but do not confirm sign-in | No acknowledgement recorded |
| E15 | Authenticate through draw email | Direct redirect to correct group; still unconfirmed |
| E16 | Reveal recipient but do not acknowledge | Organiser sees Recipient revealed, not Confirmed |
| E17 | Click I confirm my participation, revisit and repeat | Confirmed remains permanent; no changed assignment |
| E18 | Open reminder as pending participant | Correct group and unchanged recipient; explicit confirmation still required |
| E19 | Confirm every participant | N / N confirmed; reminder button disabled |
| E20 | Inspect group as ordinary participant | No progress dashboard or reminder button |
| F01 | Sign in as outsider; visit copied private group URL | 403; no group details |
| F02 | Visit same URL without login | Redirect to login |
| F03 | Reveal as owner and each participant in isolated profiles | One recipient each; no self or reciprocal pair, each recipient appears once |
| F04 | Inspect nonparticipating owner's group | No assignment or reveal control |
| F05 | Inspect SMTP messages | No assignment details |
| F06 | Inspect HTML/network responses before reveal | No recipient assignment payload |
| G01 | At 320, 375, 390, 768 and desktop widths repeat main journey | No horizontal overflow; controls visible |
| G02 | Navigate with Tab/Shift+Tab/Enter/Space | Visible focus, usable controls, skip link |
| G03 | Enable OS/browser reduced-motion preference | Reveal animation suppressed |
| G04 | Switch Greek, create group, add members, close, reveal | Greek interface and correct operation |
| G05 | Trigger invalid email in Greek and request valid link | Greek validation and email content |
| G06 | Review empty dashboard, invalid forms, archived group and gift illustrations | Usable and consistent; no wishlist |
| H01 | Stop Mailpit, add participant to open disposable group | Member retained, delivery error shown |
| H02 | Close eligible group while SMTP unavailable | Draw committed; error shown |
| H03 | Restart Mailpit and resend invitation | Successful delivery, unchanged assignment |
| H04 | Stop/restart application | Groups and assignments persist |

Throttle testing may require waiting for the rate-limit window to expire before continuing. Use separate groups for destructive closure scenarios.

## 3. Database and deployment acceptance

Repeat installation and a representative complete workflow with a dedicated empty MySQL database. Use a unique database account with privileges only on the test database; set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env. Run php artisan optimize:clear and php artisan migrate --force. Never change the existing SQLite database into a production database during testing.

For SQLite backup validation stop the application and any writers, then:

```sh
sqlite3 database/database.sqlite ".backup '/tmp/santa-acceptance.sqlite'"
sqlite3 /tmp/santa-acceptance.sqlite "PRAGMA integrity_check;"
```

Restore the backup to a separate disposable instance with the same application key and confirm group/assignment persistence. Securely remove the temporary backup afterward. For MySQL use mysqldump and restore to a separate empty test database.

Deploy a staging HTTPS instance following README and SECURE-DEPLOYMENT.md. Set APP_ENV=production, APP_DEBUG=false, APP_URL to the staging HTTPS origin, SESSION_SECURE_COOKIE=true. Run php artisan optimize:clear and php artisan optimize. Use a real test SMTP mailbox/provider for this stage.

| ID | Procedure | Expected |
|---|---|---|
| I01 | Fresh MySQL install and complete login/draw journey | Pass |
| I02 | Backup and restore to separate instance | Integrity and persistence confirmed |
| I03 | Inspect session cookie in browser developer tools on HTTPS | Secure, HttpOnly, SameSite=Lax (or stricter compatible value) |
| I04 | Submit a POST without CSRF token from a clean test client | Rejected (normally 419 or 403) |
| I05 | Request/open/consume a disposable magic link and invitation URL; inspect all web/proxy/APM/error logs | Raw token absent; record deployment config and evidence |
| I06 | Inspect web root configuration; request /.env and /database/database.sqlite | No sensitive file served |
| I07 | Request a link using staging SMTP and complete login | Real delivery works |
| I08 | Stop application and restart with production caches | Health and login/draw persist |

## 4. Optional local automated regression

Use a separate disposable checkout with development dependencies. PHPUnit defaults to in-memory SQLite; never override its database settings with a real database.

```sh
composer install
vendor/bin/phpunit
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress --memory-limit=512M
composer audit
npm ci
npm audit
npx playwright install --with-deps chromium
```

With Mailpit running and a fresh disposable migrated SQLite database, stop any existing app on port 8000, then run:

```sh
APP_URL=http://127.0.0.1:8000 MAIL_MAILER=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=1025 npm run test:e2e
```

The CI concurrency runner seeds persistent data. Run only on a fresh isolated database configured for testing, never on a live installation.

## 5. Real-server inner-circle trial

After local checks, deploy the pinned candidate to an HTTPS staging subdomain with your actual SMTP provider. Use only consenting test participants. Create an odd and an even group, with at least one group containing a nonparticipating organiser if practical. Ask one participant to delay confirmation deliberately. Share the registration URL through your usual group chat. Test one self-registration, one removal and blocked rejoin, and one existing participant accessing the group through its regular URL. Each person uses their own device and mailbox, checks the invitation and draw email, reveals privately, then confirms. Ask them to report usability issues without sharing their recipient or raw magic links.

Record expected versus actual SMTP receipt counts and timestamps (SMTP acceptance is not proof of inbox delivery). Compare organiser progress with participants' actions, verify the draw, send one reminder, have the pending participant confirm, then verify all confirmed. Check spam folders and real delivery latency, mobile layout, and Greek/English flows. Retain only aggregate results and redacted screenshots. Do not use actual gift-exchange commitments until the trial is accepted.

Browser evidence: download the acceptance-browser-evidence artifact from the candidate's Acceptance rehearsal run. Extract PNGs, videos and trace.zip. Open the trace at https://trace.playwright.dev/ or locally with npx playwright show-trace path/to/trace.zip. Evidence contains synthetic accounts only; never upload real participant traces publicly.

## 6. Acceptance record

- Candidate SHA:
- CI run URLs:
- Tester and date:
- PHP / database / browser / SMTP versions:
- PASS / FAIL / BLOCKED per ID:
- Defect IDs and evidence:
- Final decision: ACCEPT / REJECT

Any FAIL or BLOCKED mandatory item prevents final release. Corrective commits require fresh CI and a new candidate SHA; rerun affected tests and the holistic regression. Do not include raw magic links, private assignments or secrets in the acceptance report.

## Legal acceptance (mandatory)

| ID | Procedure | Expected |
|---|---|---|
| L01 | Open /terms, /privacy and /cookies without login in EN and EL | Complete translated policies, correct links |
| L02 | Open fresh profile, dismiss cookie notice, reload, open Cookie settings | Notice floats at bottom-left of viewport, remains visible while scrolling, fits mobile widths and dismisses for session; policy always accessible |
| L03 | Inspect browser storage and network before and after dismissal | Only necessary first-party cookies, no advertising or analytics requests |
| L04 | Inspect all email types and themed errors | Legal links present |
| L05 | Confirm operator identity/contact, provider details, retention schedule and international transfer safeguards in both languages | Real, verified deployment-specific details; no unsubstantiated promises |
| L06 | Verify rights requests, deletion/anonymisation procedure, log minimisation and backup expiry | Operational procedure documented and tested before public launch |
