# SecretSanta v1.0 — approved requirements

Status: approved 2026-11-30. Changes require explicit requirement revisions; tests are the contract.

## Authentication
- AUTH-01 Email-only passwordless login, SMTP magic link; automatically register verified email. No passwords or alternative login.
- AUTH-02 Cryptographically random hashed single-use tokens, 30 minute self-requested login expiry; 48 hour invitation, draw and reminder expiry; GET confirmation, POST consumption, atomic replay prevention, session rotation; 30-day session, logout.
- AUTH-03 Generic login responses, IP/email throttling, CSRF, secure cookies in production, no token logging; invitation links use same mechanism.

- AUTH-04 One self-service login email per normalized address per 15 minutes until successful token consumption resets that address's cooldown; GET and failed authentication never reset it. Independent IP throttles and purpose-specific token expiry remain.

- AUTH-05 Organiser-generated invitation, resend, draw and reminder links last 48 hours, independently of personal login cooldown. Invitation links direct members to the relevant group; expired or used links provide safe recovery without disclosing identity.

## Groups
- GRP-01 Any authenticated user can create multiple groups and join multiple groups. Name and description required; optional budget and exchange date.
- GRP-02 Owner optionally participates, enabled by default. Members have name and normalized unique email per group; invitations sent via SMTP; resend on failure/expiry; bulk entry supported.
- GRP-03 Revised: open groups permit owner-managed additions/removals, optional self-registration, and voluntary departure; only owner can close.
- GRP-04 Close & draw is a single explicit owner action, requiring at least three unique participants, odd or even. Closure freezes group and membership permanently; no reopen, edit, add, remove, redraw. Archive is a separate visibility flag.
- GRP-05 Members access only their own groups. Nonparticipating owner can manage but cannot see assignments.

- GRP-06 Optional self-registration disabled by default. Owner generates/revokes hashed 256-bit invitation tokens; email authentication and explicit join required; removed members blocked unless owner explicitly adds them. Existing members retain access after closure. Preserve intended group destination after login.
- GRP-07 Open-only editing of group details and display names, owner participation changes, confirmed deletion of open groups. Serialize mutations with closure; permanently reject changes after draw.

## Draw
- DRAW-01 Secure random shuffled circular permutation, one giver and one receiver per person, no self assignment, no reciprocal pairs for >=3.
- DRAW-02 Atomic transaction and concurrency-safe close, idempotent retries; database uniqueness on giver and recipient per group. Failed draw leaves group open with no assignments.
- DRAW-03 Only giver can retrieve their own recipient, including organiser if participating; never disclose other assignments in views, responses or mail. Notify participants after commit; SMTP failure does not roll back draw; retry available.

- DRAW-04 (approved addition): Owner-only read-only verification of persisted assignments in closed groups, including archived groups. Check exact giver and recipient sets and single complete cycle; return aggregate success or failure without exposing pairings, changing assignments or sending mail.

- DRAW-05 (approved addition): Participant acknowledgement after reveal, owner-only progress, draw/reminder SMTP messages with group-specific magic links, manual reminders only for unconfirmed participants, 15-minute per-group cooldown. No tracking pixels, pair disclosure, or draw mutation.

## Experience
- UX-01 Responsive mobile-first Blade UI, English and Greek including validation and emails, accessible keyboard and reduced-motion support. Christmas illustrations, original logo/favicon and gift reveal. No wishlist, no third-party tracking.
- UX-02 Simple flow: email → confirmation → groups → create/add or close/draw → private reveal. Empty/error/loading states; no horizontal overflow at 320px.

- UX-03 Branded HTML emails and website footer with Secret Santa logo, Powered by makeasite.gr and Fork on GitHub links.

- UX-04 All application HTTP error pages use the Christmas theme, safe generic copy and recovery navigation, preserving HTTP status and JSON API behaviour.

## Platform
- OPS-01 Laravel 13, PHP supported by Laravel 13, SQLite default and MySQL supported. Standard Composer/Artisan setup, SMTP via env, synchronous delivery; no mandatory Node, workers, Redis or custom install scripts.
- OPS-02 AGPL-3.0; README deployment guide, HTTPS, writable storage, backup guidance. Never commit secrets.

## Acceptance gates
- TEST-01 Requirement-based TDD: failing test first, implement, green, refactor; no weakening tests to pass. Map tests to IDs.
- TEST-02 Unit tests: odd/even sizes, minimum, duplicate rejection, randomness invariants, no self/reciprocal assignments.
- TEST-03 Feature/integration tests: token expiry/replay/scanner GET/throttle, invitation and mail failure, membership authorization, multi-group isolation, owner optional, open membership lifecycle, minimum, atomic closure, repeated/concurrent closure, privacy, localization, database constraints.
- TEST-04 Browser E2E: full login/invitation/create/add/close/reveal/logout flow using test SMTP or mail capture; second user and unauthorized access; desktop and mobile 320/375/390px; keyboard and reduced motion; EN/EL.
- TEST-05 Smoke tests: fresh install, migrations, landing, health, SMTP configuration, both database engines. CI runs unit, feature, smoke, E2E, Pint, static analysis and dependency audit; release only after verified green. Browser tooling is development/CI only.

- LEGAL-01 Public bilingual Terms, Privacy and Cookie Policy, linked in pages and emails; accurate operational data disclosure, AGPL-3.0 and lawful liability limits.
- LEGAL-02 Essential-only cookie notice, dismissible without consent, persistent within session and accessible via footer; no optional cookies, tracking or Google integration.
