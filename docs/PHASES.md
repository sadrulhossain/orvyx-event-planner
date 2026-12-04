# Phases

Tick a phase only when it is finished and committed.

| Done | # | Phase | Scope / files |
|------|---|-------|---------------|
| [x] | 0 | Repo scaffold and docs | .gitignore, .editorconfig, CLAUDE.md, docs/* |
| [x] | 1 | Docker infrastructure | docker-compose.yml, docker/*, scripts/check-ports.sh, Makefile, .env.example, hello apps in web/admin, web/portal, api/public |
| [x] | 2 | Laravel API | api/*, Dockerfile (composer, phpredis), /api/v1/health, /api/v1/meta/locales, JSON errors, Pest/Pint/Larastan/Scramble, make t/check |
| [x] | 3 | Auth and RBAC | Passport 13, spatie/laravel-permission, menus table, /me, /me/menus, seeders, access tests |
| [x] | 4 | Settings, sections, media | settings (singleton), sections, MediaService + WebP queue, HasSecondLanguage, PATTERNS.md |
| [x] | 5 | FAQs, services, testimonials, team, gallery | migration + model + FormRequests + Resource + Policy + public/admin routes + seeder + feature test per module; image endpoints |
| [x] | 6 | Blog, contact, webhook, OpenAPI | posts + categories (HTMLPurifier sanitising), public POST /contact (Redis captcha, honeypot, throttle, queued mail), admin inbox, ContentObserver -> signed revalidate webhook, `?lang=` on public reads, packages/api-types/openapi.json |
| [x] | 7 | Frontend workspace | pnpm workspace (root package.json, pnpm-workspace.yaml, one pnpm-lock.yaml); packages/tokens (Tailwind 4 @theme, admin + portal themes), packages/api-types (openapi-typescript), packages/api-client (typed fetch); Tailwind 4 in web/admin (Vite) and web/portal (Next); one showcase route each (/showcase); docker/node/dev.sh on pnpm |
| [x] | 8 | Admin shell | API login page + PKCE login, memory-only tokens with single-flight refresh, route guards, sidebar from /me/menus, permission-gated routes, 403/404, dashboard counts; shared DataTable/FormField/BilingualField/ConfirmDialog/Toast; config-driven CrudPage; TanStack Query + Zustand; Vitest (store, guards); Playwright login + dashboard screenshots |

| [x] | 9 | Admin modules | users, roles (permission matrix), menus (tree + reorder), settings (tabbed bilingual singleton), sections (visibility toggle, drag reorder) as CrudPage configs; API: users, roles, permissions, menus, reorder endpoints; Vitest on configs |
| [x] | 10 | Content modules | services, FAQs, testimonials, team, gallery as CrudPage configs with image upload (progress); gallery multi-upload; contact messages read-only list/detail + mark read; Vitest on configs and upload helpers |
| [x] | 11 | Blog and profile | posts CrudPage config (TipTap rich text, bilingual, draft/published `status`, cover upload, SEO fields), categories, profile page (name, password: PATCH /me); posts SEO columns; Vitest on configs |
| [x] | 12 | Portal foundation | Next App Router, locale routing (default unprefixed, second at /<code>) with messages/en.json + second.json, header/footer from public settings, generateMetadata, language switcher, section renderer (is_visible), Home, signed revalidate route; API: public settings + sections; Home screenshots per language |
| [x] | 13 | Portal pages | About, Services, Service detail (/services/<id>), Gallery, FAQ, Privacy, Terms, localised 404, in both languages; pages reuse the section views; messages fall back to the default text; API public service detail |
| [x] | 14 | Blog, contact, SEO | Blog list (category filter, pagination) and detail, contact page (captcha, honeypot, states, hours, map link), metadata/Open Graph/canonical/hreflang, sitemap.xml, robots.txt, JSON-LD, ISR tags + revalidate, Playwright smoke |
| [x] | 15 | Security, accessibility, performance | Advisory and floor re-check, composer/pnpm audit, Trivy; review of PKCE, policies (route audit script), uploads, captcha/throttle, CORS, nginx headers, secrets; axe + Lighthouse on the portal; memory sizing; findings in docs/SECURITY.md |
| [x] | 16 | Production and release | docker-compose.prod.yml (portal Node server, admin static via nginx, TLS from mounted certs, no dev ports/Mailpit, private DB, restart + healthchecks), backup/restore scripts, README, DEPLOY, CUSTOMIZE, UPGRADE, CHANGELOG, tag v1.0.0 |
| [x] | 17 | Polish and theming | admin splash, collapsible nested sidebar menu, logo + favicon upload (settings, admin, portal), manual `Site*Seeder` sample data, portal redesign, mobile-friendly admin and portal |


## Event planner phases

| Done | # | Phase | Scope / files |
|------|---|-------|---------------|
| [x] | EV0 | Fork and rename | identity sweep, own ports and names, trim pricing, FAQ and blog (docs/TRIM.md) |
| [x] | EV1 | Events API | event types, events, sessions, speakers, ticket types, registrations, public list, detail and registration with capacity check, demo seeders, feature tests |
| [x] | EV2 | Events admin | event screens, registrations list with confirm and cancel, CSV export, check-in screen, remaining capacity |
| [ ] | EV3 | Event portal | homepage, events list with calendar view, event detail, registration form and confirmation email, past events gallery, enquiry form, both languages |
| [ ] | EV4 | Tickets and reminders | QR ticket, ICS file, waiting list with promotion, reminder emails, dashboard summary |
| [ ] | EV5 | Hardening and demo data | security review, make demo and demo-reset, performance, backup test, SEO, final identity check, README |
