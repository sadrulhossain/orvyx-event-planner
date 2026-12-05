# Suggestions

Ideas for after v1, from the EV0 to EV5 work. Nothing here is built. Priority: **H** do soon, **M** worth planning, **L** nice to have.
Effort: **S** under a day, **M** a few days, **L** a phase of its own. Each item should become a row in `docs/PHASES.md` before work starts.

## Before release (verification, not features)

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 1 | Run `docs/CHECKLIST.md` end to end. The QR scan comes first: the encoder in `api/app/Services/QrCode.php` has never been read by a real scanner. | H | S |
| 2 | Run the portal Playwright suite and the admin Vitest suite; add Playwright tests for the event pages (list, calendar, register, waiting list, confirmation with QR). | H | M |
| 3 | Investigate the 220 Pest warnings (they hide real ones) and the missing `tests/Unit` folder that makes a bare `pest` print nothing useful. | M | S |
| 4 | Speed up the suite (about 6 minutes): run Pest in parallel, and look at the slow feature tests. Phpstan takes about 4 minutes on the Windows bind mount: consider a result cache. | M | S |
| 5 | A CI workflow (GitHub Actions) that runs the final check on every pull request: pint, phpstan, pest, composer and pnpm audit, route audit, secrets, floors, compose config. | H | M |
| 6 | Automatic dependency alerts (Dependabot or similar) so advisories like the six fixed on 2026-12-05 are caught in days, not at the end of a phase. | H | S |

## Registrations and tickets

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 7 | Online payment for paid tickets (a local gateway such as bKash or SSLCommerz). Today staff confirm payment by hand. Needs a webhook, a payment status, refunds and a decision on fees. | H | L |
| 8 | Time-limited waiting-list offer: promoted people get 24 hours to confirm, then the seat goes to the next person. Needs an `offered_at` column, an expiry job and a changed email. | M | M |
| 9 | Show the waiting-list position on the confirmation page ("you are 3rd in line"). | L | S |
| 10 | Let a registrant cancel from the confirmation page or email link (signed link), which frees seats and promotes the waiting list. Today only staff can cancel. | H | M |
| 11 | Resend the confirmation email from the admin, and attach the `.ics` file to the confirmation email instead of linking to it. | M | S |
| 12 | Names per ticket (one registration of 4 tickets, 4 attendee names) and a QR per attendee, for door check-in of groups. | M | M |
| 13 | Promo codes and early-bird prices (ticket `sales_start_at` and `sales_end_at` exist; a discount code does not). | M | M |
| 14 | A camera QR scanner in the admin check-in screen instead of typing the code. | H | M |
| 15 | Sign the QR payload (code plus a short MAC) so a door scanner can reject a made-up code offline. | L | S |
| 16 | A PDF ticket or wallet pass for people who print or save tickets. | L | M |
| 17 | Per-session capacity (workshops inside a conference), with registration for sessions. | L | L |
| 18 | Email the registrants when an event is cancelled, moved or its venue changes. | H | M |
| 19 | Reminder at more than one time (7 days and 24 hours), and SMS reminders (the phone number is already collected). | M | M |
| 20 | Email the organiser when a registration arrives, a payment is pending too long, or an event is nearly full. | M | S |

## Organiser tools

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 21 | Duplicate an event (copy tickets, speakers, sessions) and recurring events. | M | M |
| 22 | Per-event report: registrations over time, ticket mix, check-in rate, revenue; export beyond CSV. | M | M |
| 23 | An audit trail of status changes on registrations (who confirmed, cancelled or checked in, and when). | M | M |
| 24 | Bulk actions on registrations (confirm many paid ones, email everyone of an event). | M | M |
| 25 | Close events automatically when they end (`status` stays `published` today; the API only treats them as closed by date). | L | S |

## Portal, SEO and content

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 26 | Structured data: offers with availability and the event status (scheduled, cancelled) in the JSON-LD; check it in Google's Rich Results test. | M | S |
| 27 | Search and more filters on `/events` (city, price, date range); calendar subscription feed (one `.ics` URL for all upcoming events). | M | M |
| 28 | Share buttons and a per-event Open Graph image generated from the event cover. | L | M |
| 29 | A third language (the second-language columns are fixed pairs, so this needs a design decision first; see `docs/CUSTOMIZE.md`). | L | L |

## Data, privacy and security

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 30 | A retention rule for personal data: anonymise phone and email of registrations some months after the event, and a delete-my-data path. | H | M |
| 31 | A cookie and privacy notice that names what registration stores; the privacy page is still a generic template the business must review. | H | S |
| 32 | The reference code is the only secret for the ticket and calendar pages. Consider a longer code or a signed link in emails, and an alert on many failed lookups. | M | S |
| 33 | Rate limits live in the database cache (as does the queue). Move to Redis if traffic grows; the choice was recorded in `docs/DECISIONS.md`. | L | M |
| 34 | Replace the in-house QR encoder (version 1 only, fixed mask, 14 bytes) with a maintained library if you ever need longer payloads. It must be added to `docs/VERSIONS.md` first. | L | S |

## Operations

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 35 | Schedule `scripts/backup.sh` (cron or a container) and copy backups off the server; test a restore on a spare stack every few months. | H | S |
| 36 | Monitoring: uptime check on `/api/v1/health`, alert on failed queue jobs (`failed_jobs`) and on a stopped scheduler (reminders silently stop otherwise); a healthcheck for `php-scheduler`. | H | M |
| 37 | Email deliverability for the registration and reminder mail: SPF, DKIM and DMARC on the sending domain; a transactional mail provider instead of plain SMTP. | H | S |
| 38 | Error tracking for the API and portal (for example Sentry) and log shipping. | M | M |
| 39 | Re-run Trivy and `pnpm audit` on a schedule, and re-check `docs/VERSIONS.md` floors monthly. | M | S |
| 40 | Lighthouse on the target VPS over TLS, with the numbers recorded in `docs/SECURITY.md` (the host used so far was slow and without TLS). | M | S |

## Developer experience

| # | Suggestion | Pri | Effort |
|---|------------|-----|--------|
| 41 | The dev database had no users when I counted them during the EV5 backup drill (before any restore): check that `make demo-reset` leaves a working superadmin from `.env`, and print the sign-in details. | M | S |
| 42 | Composer installs time out on the Windows bind mount: document `COMPOSER_PROCESS_TIMEOUT=0` in the README, or keep `vendor/` in a named volume. | L | S |
| 43 | A `make test-all` that runs the targeted checks in a sensible order and stops at the first failure, plus a short `docs/` page on the usual failures. | L | S |
