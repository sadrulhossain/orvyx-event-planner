# Manual release checklist

Things that were typechecked or unit-tested but never done by a person. Tick each one on a real stack before a release.
Dev URLs: portal http://orvyx-events.localhost:37080, admin http://admin.orvyx-events.localhost:37080, Mailpit http://localhost:37026.

## 0. Prepare

- [ ] `docker compose up -d --build --wait`, then `make demo` (events, tickets, registrations, both languages).
- [ ] Delete `web/portal/.next`, restart the `node` container (dev edits do not reach its file watcher on Windows).
- [ ] Sign in to the admin with the superadmin account.

## 1. Registration and QR ticket (phone + browser)

- [ ] Portal `/events`: the list and the month calendar show the demo events; switch to the second language (`/bn`) and back.
- [ ] Open an upcoming **free** event, click Register, submit a valid form with your own email address.
  Expected: redirect to `/registration/EV-XXXXXXXX`, status Confirmed, a QR code and an "Add to calendar" link.
- [ ] **Scan the QR with a phone camera.** Expected: the text is exactly the reference code. If it does not scan, stop: the encoder (`api/app/Services/QrCode.php`) is wrong.
- [ ] Click "Add to calendar": an `.ics` file downloads and opens in a calendar app with the right title, time (Asia/Dhaka) and venue.
- [ ] Mailpit: the confirmation email arrived, in the language you registered in, with the code and the calendar link (the link opens the file).
- [ ] Register for a **paid** event: status "Waiting for payment", the QR still shows, the email says payment is pending.

## 2. Waiting list (browser + admin)

- [ ] In the admin, Events: open an upcoming event and set its capacity to the seats already booked (or pick a nearly full demo event).
- [ ] Portal: the event page now offers "Join the waiting list" instead of Register. Submit with 1 ticket.
  Expected: confirmation page titled "You are on the waiting list", **no QR and no calendar link**, the email says no seat is held.
- [ ] Admin, Registrations: filter Status = Waiting list; the new row is there. Check-in on that row is refused.
- [ ] Cancel one confirmed registration of the same event. Expected within a minute (queue worker): the waiting person becomes Confirmed (or Pending if paid) and gets the "A seat opened up" email; their confirmation page now shows the QR.
- [ ] Raise the event capacity (and the ticket quantity if it is the limit) while someone waits: they are promoted the same way.

## 3. Reminders

- [ ] Admin: edit a demo event so it starts in about 5 hours and has a confirmed registration with your email.
- [ ] `docker compose exec php php artisan events:send-reminders`. Expected: "Reminders queued: 1" (or more), a reminder email in Mailpit; run it again and nothing more is sent.
- [ ] The scheduler container (`php-scheduler`) is running, so this happens hourly without you.

## 4. Check-in and dashboard (admin)

- [ ] Admin > Check-in: pick the event, type the reference code from step 1. Expected: checked in; Undo works; a pending paid registration shows "Confirm and check in".
- [ ] Admin > Dashboard: the Events summary shows upcoming events, seats booked / capacity, waiting-for-payment, waiting list and checked-in counts, and a working link to the next event.
- [ ] Admin > Registrations: Export CSV opens in a spreadsheet, a name that starts with `=` shows as text.

## 5. Look and accessibility (browser)

- [ ] Event page, registration form and confirmation page on a phone-width window, in both languages: nothing overflows, right-to-left safe spacing, QR is readable.
- [ ] `docker compose --profile e2e run --rm --no-deps -T -w /app/web/portal e2e npx playwright test` passes (smoke, axe).
- [ ] `docker compose exec -T node sh -c 'cd /app/web/admin && pnpm vitest run'` passes.

## 6. Destructive and production-only (you decide)

- [ ] `make demo-reset FORCE=1` on a dev stack you can lose: the demo reloads; on a stack with `APP_ENV=production` it refuses.
- [ ] Production: `sh scripts/backup.sh`, then on a spare stack with `.env.prod` `sh scripts/restore.sh backups/<timestamp>`, sign in, open a registration, open an uploaded image.
- [ ] Production over TLS: Lighthouse on `/`, `/events`, an event page (mobile profile). Record the scores in `docs/SECURITY.md`.
- [ ] `docker compose -f docker-compose.prod.yml --env-file .env.prod config -q`, then bring the stack up and confirm every container is healthy.

## 7. Decision still open

- [ ] A waiting person is confirmed the moment a seat opens. If you want a time-limited offer ("claim within 24 hours"), that is a new phase.
