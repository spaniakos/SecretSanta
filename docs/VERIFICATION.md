# Release verification — v1.0 acceptance candidate

## Verified baseline

Original audited revision: a1d3c38f9a070fbac486b82879f2dad1f15cfa45.
Latest verified feature baseline: 319c2930d3c5e96839bc37f4aa17d1ca32d0ebbc (all three workflows passed: 46455722818, 46455709238, 46455709171). The updated browser evidence must pass on the final candidate SHA.
Push and pull-request workflows passed:
- https://github.com/spaniakos/SecretSanta/actions/runs/46452128133
- https://github.com/spaniakos/SecretSanta/actions/runs/46452144355

Audit regression commit 1c18405 failed before implementation; corrective commit a1d3c38 passed. No test exclusions were introduced.

## Requirements traceability

| Requirement | Automated evidence | Additional acceptance |
|---|---|---|
| AUTH-01 | AuthTest, Browser/santa.spec.ts (real SMTP) | Actual provider delivery |
| AUTH-02 | AuthTest, Concurrency/run.php | Expired link and session behaviour in deployment |
| AUTH-03 | AuthTest, HardeningTest, route middleware | HTTPS cookies, CSRF, all proxy log sinks |
| AUTH-04 | AuthTest, HardeningTest | Pending login cooldown and repeated successful logins |
| UX-03 | AuthTest, Browser/acceptance.spec.ts | Branded HTML mail in actual inbox clients |
| AUTH-05 | InvitationExpiryTest | 48-hour invitation validity, independent cooldown and recovery |
| UX-04 | InvitationExpiryTest, Browser/acceptance.spec.ts | Branded error pages, HTTP status preserved |
| GRP-01 | GroupTest, HardeningTest, Browser/santa.spec.ts | Optional budget/date, multiple groups |
| GRP-02 | BulkTest, GroupTest, HardeningTest, Browser/santa.spec.ts | Invitations and recovery |
| GRP-03 | GroupTest, BulkTest, OpenGroupTest | Verify open management and locked immutability |
| GRP-06 | OpenGroupTest, Browser/acceptance.spec.ts, Concurrency/run.php | Share and self-register with real mailbox |
| GRP-07 | OpenGroupTest, Browser/acceptance.spec.ts, Concurrency/run.php | Open group edits, leave, removal and deletion |
| GRP-04 | GroupTest, HardeningTest, Concurrency/run.php | Archive and closure confirmation |
| GRP-05 | GroupTest, HardeningTest, PrivacyTest, Browser/santa.spec.ts | Authenticated outsider browser |
| DRAW-01 | DrawTest (100 iterations each size 3–40 and 101), DrawCompletenessTest (every size 3–40 on both databases) | Odd/even groups |
| DRAW-02 | GroupTest, AssignmentIntegrityTest, Concurrency/run.php | No redraw |
| DRAW-03 | PrivacyTest, HardeningTest, Browser/santa.spec.ts | Separate browser profiles |
| DRAW-04 | DrawIntegrityCheckTest | Owner-only button, aggregate result and archived group verification |
| DRAW-05 | ParticipationTest, DrawCompletenessTest, Browser/santa.spec.ts, Browser/acceptance.spec.ts | Real SMTP receipt and independent participant confirmation |
| UX-01 | LocaleTest, Browser/santa.spec.ts | Full bilingual review, keyboard and reduced motion |
| UX-02 | Browser/santa.spec.ts | Visual review and error states |
| OPS-01 | SQLite/MySQL CI, SmokeTest, locked dependencies | Fresh production-only install |
| OPS-02 | README, LICENSE, SECURE-DEPLOYMENT.md | Deployment log redaction and backup/restore |
| TEST-01 | Git history RED/GREEN and this map | Final acceptance record |
| TEST-02 | DrawTest | None |
| TEST-03 | Feature suite and concurrency runner | Deployment-specific security controls |
| TEST-04 | Browser/santa.spec.ts, five viewport projects | Actual devices and full Greek journey |
| TEST-05 | .github/workflows/tests.yml | Production-only installation and deployed SMTP |

## Audit disposition

AUD-01: deployment guidance added; credential redaction remains a mandatory environment acceptance gate, not certified by CI.
AUD-02: concurrent token consumption passed on both databases.
AUD-03: individual addition rate limit verified by HardeningTest.
AUD-04: composite foreign keys verified by AssignmentIntegrityTest.
AUD-05: production secure-cookie default implemented; actual HTTPS cookie attributes must be checked.
AUD-06: organiser display name without email fallback verified by HardeningTest.
AUD-07: separate archive listing verified by HardeningTest.
AUD-08: generated browser artifacts and local database sidecars excluded by .gitignore.

This is a repository review, not an external penetration test. The candidate is eligible for manual acceptance after the documentation revision passes the full CI workflow. Do not equate green CI with certification of a specific production environment.

| LEGAL-01 | LegalTest | Public bilingual policies |
| LEGAL-02 | LegalTest, Browser/acceptance.spec.ts | Essential-only notice and settings access |
