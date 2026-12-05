# Reference patterns

Copy these shapes, do not invent new ones. Reference module: Sections (`Section*` under `api/app`);
singleton reference: Settings. Paths below are relative to `api/app` unless noted.

## New module checklist
1. **Migration + Model**: `#[Fillable]`, `casts()`. Bilingual text = columns `x` + `x_2nd`, `use HasSecondLanguage`.
2. **Policy** `Policies/<Model>Policy.php`: one method per action, `$user->checkPermissionTo('<module>.<action>')`.
   Permission names are `<module>.<action>`; the superadmin passes via `Gate::before`.
3. **FormRequest** `Http/Requests/Api/V1/<Action><Model>Request.php`: `authorize()` returns
   `$this->user()?->can('<ability>', $model)` (403 comes before validation). `rules()` use `sometimes`
   for PATCH and wrap bilingual fields in `Bilingual::rules([...])`.
4. **Resource** `Http/Resources/Api/V1/<Model>Resource.php`: explicit field list, both languages, no model dumps.
5. **Controller** `Http/Controllers/Api/V1/<Model>Controller.php`: thin. Reads call `Gate::authorize()`; writes
   type-hint the FormRequest, `$model->update($request->validated())`, return the Resource. The first docblock
   line is the Scramble title. Never build error JSON by hand: `Exceptions/JsonErrorRenderer` shapes it.
6. **Routes** in `routes/api.php`, inside the `auth:api` group: `apiResource(...)->only([...])`, `apiSingleton`
   for one-row tables; no create/delete for seeded rows. Non-model routes use `->middleware('can:<perm>')`.
7. **Seeder** `database/seeders/<Module>ModuleSeeder.php` extends `ModuleSeeder` (permissions, menu tree, role
   grants). Seed defaults with `firstOrCreate` so re-seeding never overwrites edits. Add it to `DatabaseSeeder`.
8. **Tests** `tests/Feature/<Module>/`: 401 anonymous, 403 missing permission, happy path, 422 validation
   (assert the field keys), seeder idempotence. Authenticate with `actingAsRole($role, [$perms])` (`tests/Pest.php`).

## Uploads
- `Services/MediaService`: `store($file, '<dir>')` returns the path kept in the model's `image` column;
  `describe($path)` goes in the Resource; `delete($old)` on replace or remove.
- Images upload through their own multipart endpoint: `POST|DELETE <resource>/{id}/image`
  (`SectionImageController`). Validate with `MediaService::imageRules()` (mime by content, size, dimensions).
- Files live at `<dir>/<random>/original.<ext>`; the queued `Jobs/GenerateWebpVariants` adds `<width>.webp`.

## Config and environment
- `env()` is read only in `config/*.php` (e.g. `config/locales.php`, `config/uploads.php`).
- Tests force their environment in `tests/bootstrap.php` (testing DB, array cache, sync queue); compose env
  beats phpunit.xml. Each compose service lists its own `environment:` (see `x-php` in `docker-compose.yml`).

## Public reads, contact, webhook (phase 6)
- Public reads live in the `LocalizePublicResponse` route group (`public/*`): the controller's `publicIndex`/`publicShow` skips
  `Gate::authorize` and returns visible rows only. `?lang=` collapses `x`/`x_2nd` pairs; no per-resource code is needed.
- Rich text: assign it to a model attribute whose setter calls `Services/HtmlSanitizer` (for example a future event description); never sanitise in controllers.
- Public forms: honeypot field (`prohibited` rule), `Services/Captcha` checked in the FormRequest's `after()`, named limiter in
  `AppServiceProvider`, queued Notification to `Notification::route('mail', ...)`. Answer with `{"data":{"received":true}}`.
- Content-change webhook: add the model to the list in `AppServiceProvider::boot()` (it gets `ContentObserver`); tag = table name.
  Not for private data (contact messages). Tests use `Http::fake()` per test.
- OpenAPI: `php artisan scramble:export --path=storage/openapi.json` (php container) exports Scramble's spec to `packages/api-types/openapi.json`; commit it when routes change.

## Frontend (phase 7)
- Theme: import `tailwindcss` then `@gd/tokens/<app>.css` in the app's one CSS file. Use token utilities (`bg-primary-600`, `text-ink`,
  `border-line`, `font-display`), never raw hex. New tokens go in packages/tokens, not in an app.
- Data: type API data with `components['schemas'][...]` from `@gd/api-types`; call the API with `@gd/api-client` (`createClient`), never raw fetch.
- Regenerate after API changes: `scramble:export` (migrated DB), then `pnpm generate:types`; commit both outputs.
- Tailwind only sees literal class names: map values to full class strings, do not build them with template pieces.

## Admin module (phase 8)
- A CRUD screen is one entry in `web/admin/src/modules.ts`: `key` (permission prefix: `<key>.view|create|update|delete`), `path` (matches the
  `/me/menus` row), `endpoint`, `columns`, `fields` (`bilingual: true` renders "Title (EN)" / "Title (FR)" from `/v1/meta/locales`). The router,
  permission gate and buttons follow from it; add a page component only when the screen is not plain CRUD.
- Calls go through `src/api.ts` (token + refresh handled); never read tokens from the store in components. Use `can('x.y')` for UI gating,
  the API remains the authority.
- Shared pieces: `DataTable`, `FormField`, `BilingualField`, `ConfirmDialog`, `Toast`; do not add a second of any.

## Admin modules (phase 9)
- CrudPage extensions, each used by two modules: `type: 'checkgroup'` (string[]; grouped options render a matrix) with `optionsFrom`
  (options fetched from the API) for users/roles; `reorder: {endpoint, group?}` (drag rows, sends `PUT {ids}`) for sections/menus.
- Inline boolean save in a table cell: `ToggleCell` from a column's `render`. Not a CrudPage feature.
- Single-record screens are not CrudPage: `SettingsPage` + a `SingletonConfig` (tabs of dot-path fields, e.g. `hours.mon.open`).
- API: reorder endpoints are `PUT <resource>/reorder {ids}` registered before the resource route (`ReorderRequest` subclass per table).
  The superadmin role is never assignable, editable or deletable through the API; a non-superadmin can only grant permissions they hold.

## Content modules (phase 10)
- `image: true` on a CrudConfig adds the image panel to the edit form (`POST|DELETE <endpoint>/<id>/image`); show it in the list with a column `render`.
- Uploads use `lib/upload.ts` `uploadFile` (XHR, for progress; same token refresh as the client). Validate with `checkImage` first, the API stays the authority.
- Bulk upload is `GalleryUploader` (create item, then upload; a failed upload deletes the empty item), mounted via `pages` in router.tsx.
- Read-only screens that are not CrudPage (contact inbox) are a page plus an `InboxConfig` (`messagesConfig.ts`).

## Rich text and profile (phase 11)
- Rich text: field `type: 'richtext'` (TipTap, `components/RichText.tsx`, HTML in and out; works with `bilingual`). Keep its extensions inside the
  HtmlSanitizer allowlist (api `HtmlSanitizer::ALLOWED`); add a tag there first if the editor needs one.
- Own account: `PATCH /v1/me` (`ProfileController`), page `pages/Profile.tsx`; no permission, any signed-in user.

## Portal (phase 12)
- Locales: `lib/i18n.ts` reads LOCALE_DEFAULT / LOCALE_SUPPORTED. `proxy.ts` rewrites unprefixed paths to `/<default>/...` and redirects an explicit
  default prefix away; pages live under `app/[locale]/`. Build links with `localePath(locale, path)`, never by hand. Env is server-only: client
  components take `locales` / `unprefixed` as props (see `LanguageSwitcher`).
- Text: `messages/en.json` (default locale) and `messages/second.json` (second); add every key to both. Content text comes from the API with `?lang=`.
- Data: only through `lib/api.ts` (`apiFor(locale)`, server side, `API_INTERNAL_URL`). Reads are `revalidate: 3600` and tagged with the API table name;
  `POST /api/revalidate` (HMAC, same secret as the API webhook) expires a tag. New public resource: add it to `TAGS` there.
- Sections: add a view to `components/sections/index.tsx` keyed by the section `key`; the renderer skips `is_visible: false` and falls back to a generic view.
- Styling: logical utilities only (`ms-`, `me-`, `ps-`, `pe-`, `text-start`, `border-s`), so RTL locales work. `images.unoptimized` is on: use `components/Media.tsx`.
- Dev note: after changing a server component that a client component consumes, a stale Turbopack cache can serve old props; `rm -rf web/portal/.next` and restart node.
- Screenshots: `docker compose --profile e2e run --rm --no-deps -T -w /app/web/portal e2e npx playwright test`.

## Portal pages (phase 13)
- A page for a section is `lib/section-page.tsx` `sectionPage('<key>', [extra keys])` in a two-line `page.tsx`: it renders the same `SectionBlock` view as Home
  (title becomes the h1) and 404s when the section is hidden. Add the key to `SECTION_PAGES` so the header links to the page instead of a Home anchor.
- Static legal text (`privacy`, `terms`) lives in `messages/*.json` under `legal`, with `{site}` / `{email}` filled from settings (`lib/legal-page.tsx`).
  It is a generic template: the business must review it.
- `getMessages` falls back key by key to `en.json`, so a missing or empty entry in `second.json` shows the default text. API content does the same via `?lang=`.
- 404: `app/[locale]/[...rest]/page.tsx` calls `notFound()` for unknown paths; `not-found.tsx` must not read request headers (that makes every locale route dynamic, no ISR): `NotFoundContent` picks the locale from the URL.
- Proxy matcher: keep the double backslash in `.*\..*`; a single one silently matches nothing useful. After editing `proxy.ts` restart node with a clean `.next`.

## Contact and SEO (phase 14)
- Every page builds its metadata with `lib/seo.ts` `pageMetadata({locale, path, siteName, ...})`: title, description, canonical, hreflang (all locales + x-default), Open Graph, Twitter.
  `SITE_URL` is the public origin used for all absolute URLs; `metadataBase` is set in the locale layout.
- JSON-LD goes through `components/JsonLd.tsx` (escapes `<`): LocalBusiness on Home. Build the objects in `lib/seo.ts`.
- `app/sitemap.ts` and `app/robots.ts` use the same cached, tagged fetches as the pages, so the revalidate webhook refreshes them. New public page: add it to the sitemap.
- Contact: `components/ContactForm.tsx` talks only to `app/api/contact/*` (server proxies to the API; the captcha is one-time, refetched after every submit). The honeypot field is `website`.
- Smoke tests: `web/portal/e2e/smoke.spec.ts` (`docker compose --profile e2e run --rm --no-deps -T -w /app/web/portal e2e npx playwright test smoke`). The contact test leaves one message with subject `e2e-smoke`; the blog test skips without published posts.

## Security and quality gates (phase 15)
- Security gates: `php artisan security:routes` (every `auth:api` route needs `can:` or a policy/Gate call; own-account routes are listed in `AuditRoutes::ALLOWED`), `scripts/check-secrets.sh`, `scripts/check-floors.mjs`. A new route gets its check; do not add allowlist entries.
- nginx: `include /etc/nginx/snippets/security-headers.conf;` in every server and in every location that sets its own `add_header` (those replace inherited ones). Set the CSP per vhost.
- The OAuth authorize step is S256-only (`RequirePkceS256`). Cross-origin API access is closed; list origins in `CORS_ALLOWED_ORIGINS` only when a browser app needs it.
- Portal: never read `headers()` or `cookies()` in the locale layout, `not-found.tsx` or shared components (every page turns dynamic and loses ISR). `web/portal/e2e/a11y.spec.ts` (axe) must stay at zero violations; white text needs `bg-brand-700` or darker.
- Dev edits do not reach the node container's file watcher on Windows: after changing code, stop node, delete `web/portal/.next` and start it again.

## Production (phase 16)
- Production lives in `docker-compose.prod.yml` + `docker/prod/` + `.env.prod`, never in the dev compose file. Images contain the code; nothing is bind-mounted except TLS certs. Do not publish ports other than 80/443.
- A new env variable: add it to the `x-php` (or service) `environment:` in the prod file, to `.env.prod.example` and to the production table in ENV.md. Required secrets use `${VAR:?message}`.
- A new service needs `restart: always`, a `healthcheck`, the `logging` anchor and a `depends_on` with `condition: service_healthy`.
- The portal builds on first container start (it needs the API); bump `IMAGE_ID` per release. The php entrypoint migrates and caches config; seeders are run by hand (UPGRADE.md).
- Backups: `scripts/backup.sh` / `restore.sh`. Anything new that holds state (a volume) must be added to both.

## Events (phase EV1)
- Models: `EventType`, `Event` (status draft|published|closed), `Speaker` and `EventSession` and `TicketType` (all belong to one event), `Registration`
  (pending|confirmed|cancelled, unique `reference_code` like `EV-7KQ3M9XP`). `Event::description` goes through `HtmlSanitizer`.
- Seats: pending and confirmed registrations hold seats (`Registration::ACTIVE`); cancelled ones free them. A booking must fit both the ticket
  type `quantity` and the event `capacity`. Never count seats outside `Services/RegistrationService`, which locks the event row inside a transaction.
- Free tickets (price 0) are confirmed at once; paid ones stay pending until staff confirm (`PATCH /v1/registrations/{id}` with `status`).
  `checked_in: true|false` sets or clears `checked_in_at`. Restoring a cancelled registration re-checks the seats.
- Public: `GET public/event-types`, `public/events` (`type`, `when=upcoming|past`, 12 per page), `public/events/{slug}` (sessions, speakers, tickets with `seats_left`),
  `POST public/events/{slug}/registrations` (limiter `registration`, honeypot `website`). Drafts answer 404. The registrant gets only a reference code back, never other people's data.
- Admin routes use the dashed resource name (`event-types`, `ticket-types`, `sessions`) with permission prefixes `event_types`, `ticket_types`, `sessions`, `events`, `speakers`,
  `registrations` (view and update only). Lists take an `event_id` filter; registrations take `status`, `ticket_type_id` and `q`. Events, ticket types and event types that are in use refuse deletion (422).
- Public content models (events, types, speakers, sessions, ticket types) are observed for the portal revalidate webhook; `Registration` is private and is not.
- Demo data: `Database\Seeders\Site\SiteEventsSeeder` (part of `SiteDataSeeder`), idempotent.

## Events admin (phase EV2)
- Events and event types are modules in `web/admin/src/eventsConfig.ts` (listed by `modules.ts`). An event has `newPath` / `editPath`, so Edit and New open the page
  `pages/EventEditor.tsx` instead of a dialog: the details form (`CrudForm`, exported from `CrudPage`) and then three embedded `CrudPage`s from `eventChildren(eventId)`
  (ticket types, speakers, sessions). A child config sets `scope: { name: 'event_id', value }`: lists are filtered by it and new rows get it. `embedded` swaps the page title for a section heading.
- Custom pages: `Registrations.tsx` (filters event, status and search; the event filter lives in the URL as `?event_id=`; confirm and cancel per row; CSV export), `CheckIn.tsx`
  (pick the event, type a reference code or phone, check in or undo; pending payments are confirmed and checked in together).
- Staff reach check-in with `registrations.update`; CSV export needs `registrations.export` (admin only). `GET /v1/registrations/export` takes the same filters as the list and
  streams a UTF-8 CSV; cells that start with `=`, `+`, `-`, `@`, tab or CR are prefixed with `'`. The browser cannot send the bearer token on a plain link, so `lib/download.ts` fetches the file and saves the blob.
- Seats: admin events carry `seats_taken` and `seats_left`, ticket types carry `seats_left`. The registrations list takes `checked_in=1|0` for the door counts.

## Event portal (phase EV3)
- Pages: `/events` (list or `?view=calendar&month=YYYY-MM`, `?type=` filter), `/events/[slug]` (schedule by day, speakers, venue map link, tickets, photos, schema.org Event), `/events/[slug]/register`,
  `/registration/[code]` (dynamic, noindex), `/past-events`, `/enquiry`. Home's `events` section shows the next three. Views are in `components/events/`; date helpers in `lib/events.ts` (always `EVENT_TZ`).
- Forms are client components posting to a route handler that relays to the API (`app/api/events/[slug]/register`, `app/api/enquiry`), the same pattern as `/api/contact`; field errors come back as `error.details`.
- Fetches of `/public/events` revalidate every 60 s and carry the tags of all tables an event page shows (see `TAGS` in `lib/api.ts`); `/public/registrations/*` is `no-store`.
- The calendar is a server-rendered month grid: a dot per day on a phone, event names from `sm` up, and the month's events always listed below the grid.
- API: `GET public/events?month=&per_page=`, `GET public/registrations/{code}` (throttle `lookup`), `POST enquiries` (throttle `enquiry`), `RegistrationConfirmed` and `NewEnquiry` notifications (queued).

## Tickets and reminders (phase EV4)
- Waiting list: status `waiting` holds no seats (not in `Registration::ACTIVE`). A public booking that does not fit is refused with 422 `quantity`, unless the form sends `join_waitlist: true`; then it is kept as `waiting`.
  Seats freed by a cancel or waiting change, a bigger event `capacity` or ticket `quantity` call `RegistrationService::promoteWaiting()` (oldest first, one that does not fit is skipped; free tickets become `confirmed`,
  paid ones `pending`; `WaitlistPromoted` is emailed). Waiting or cancelled registrations cannot be checked in. Staff can move a waiting registration in by confirming it (needs free seats).
- Ticket: `GET public/registrations/{code}/ticket.svg` (QR of the reference code, `Services/QrCode`, a small in-house encoder: version 1-M, at most 14 bytes, no dependency) and `.../event.ics` (`Services/IcsCalendar`).
  Both are for pending and confirmed registrations only and use the `lookup` throttle. The portal relays them at `/api/registration/<code>/ticket|calendar`; the confirmation page shows the QR and an "Add to calendar" link.
- Reminders: `php artisan events:send-reminders` (scheduled hourly in `routes/console.php`) emails confirmed registrants of published events that start within `EVENTS_REMINDER_HOURS` (default 24), once each (`reminded_at`).
- Dashboard: `GET /v1/dashboard` adds `events_summary` (upcoming events, seats booked vs capacity, pending, waiting, checked in, next event) for users who may view events and registrations.

## Hardening and demo (phase EV5)
- Seat sums: public event reads preload `seats_taken` with `withSum` on events and ticket types; `Event::seatsTaken()` and `TicketType::seatsTaken()` use it when present. A new list of events must do the same (see `PublicQueriesTest`).
- Demo: `make demo` loads `SiteDataSeeder` (idempotent); `make demo-reset` runs `php artisan demo:reset` (migrate:fresh, seeders, demo data), which refuses when `APP_ENV=production`. Demo data lives only in `Database\Seeders\Site`.
- Backups: `COMPOSE="docker compose" BACKUP_DIR=.cache/bk sh scripts/backup.sh` backs up the dev stack; restore with `restore.sh <dir>`. Results of the EV5 drill: docs/SECURITY.md.
