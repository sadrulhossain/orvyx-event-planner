# Product overview

A ready-to-launch website for an event planner. Visitors browse events, register and receive a QR ticket on a fast public website in two languages; the organiser and their team run the events from a private admin area, with no developer needed for day-to-day changes.

## At a glance

| Part | What it is | Who uses it |
|------|------------|-------------|
| **Public website (portal)** | Events, calendar, registration, tickets | Guests and visitors |
| **Admin area** | A private dashboard to run events and edit content | The organiser and staff |
| **Backend (API)** | Stores the data, handles logins, sends emails | Works behind the scenes |

## What the client gets

- **A branded website** with their logo, favicon, colours, business name, contact details, opening hours and social links.
- **Two languages**: English plus one more of their choice (for example Bangla). Visitors switch language from the header; the second language has its own address (`/bn`).
- **An admin dashboard** to change all content without code, with an overview of what has been added and which messages are unread.
- **Staff accounts with roles**: the owner decides who can see and edit what.
- **Events and tickets**: event types, events with sessions, speakers and ticket types, capacity checks so seats are never oversold, free tickets confirmed at once and paid ones confirmed by staff.
- **Registrations**: a confirmation email and reference code, a QR ticket and calendar (.ics) file, a waiting list that promotes people when seats free up, reminder emails before the event, a check-in screen for the door, CSV export and a dashboard summary.
- **Enquiries**: a form for people who want the organiser to plan an event for them.
- **A contact inbox**: messages from the contact form arrive in the admin (and by email), can be read and marked as read.
- **Ready for search engines**: page titles and descriptions, social-sharing previews, a sitemap and structured data are produced automatically.
- **Works on phones**, tablets and desktops, for both the website and the admin.
- **Secure by default**: protected logins, permission checks on every action, spam protection on the contact form, safe image uploads. Review results are in [SECURITY.md](SECURITY.md).
- **Optional demo content** so the site looks complete on day one, then replaced with the client's own content.

## Website sections and pages

Pages visitors see (every one in both languages):

| Page / section | What it shows |
|----------------|---------------|
| **Home** | Hero banner, next events, about summary, services, team, testimonials, gallery and contact call-to-action, each can be switched on or off |
| **Events** | List and month calendar, event detail with schedule, speakers, venue and tickets, registration form, confirmation page with QR ticket |
| **Past events** | Photos from events already held |
| **Plan your event** | Enquiry form |
| **About us** | The business story and team |
| **Services** | List of services, each with its own detail page and optional price |
| **Gallery** | Photo gallery |
| **Testimonials** | Customer reviews |
| **Team** | Staff profiles with photos |
| **Contact** | Contact form, opening hours, map link, social links |
| **Privacy and Terms** | Legal pages |
| **Friendly 404** | A branded "page not found" |

## What the admin can manage

| Area | What the client can do |
|------|------------------------|
| **Settings** | Business name, logo, favicon, currency, contact details, hours, social links, in both languages |
| **Sections** | Show or hide homepage sections and drag them into the order they prefer |
| **Events** | Event types, events (with ticket types, speakers and sessions), registrations (confirm, cancel, waiting list, CSV export) and the check-in screen |
| **Enquiries** | Read and follow up requests to plan an event |
| **Services** | Add, edit and remove services, with images |
| **Team** | Staff profiles and photos |
| **Testimonials** | Customer quotes |
| **Gallery** | Upload many photos at once |
| **Contact messages** | Read, review and mark messages as read |
| **Users and roles** | Invite staff, choose exactly what each role may do |
| **Menus** | Reorder what appears in the admin sidebar |
| **Profile** | Each user's own name and password |

Content changes appear on the public website straight away. Uploaded images are automatically converted to a light, fast format.

## Technology

| Layer | Technology |
|-------|------------|
| Public website | Next.js, Tailwind CSS |
| Admin area | React (Vite), Tailwind CSS, TipTap editor |
| Backend | Laravel (PHP) with OAuth 2 sign-in |
| Database | MariaDB |

Exact versions: [VERSIONS.md](VERSIONS.md).

## Making it theirs

The look (colours, logo, texts, images) is set from the admin. Adding a new language, changing the brand palette or adding new kinds of content is a small code change by a developer: see [CUSTOMIZE.md](CUSTOMIZE.md).

## More information

| Topic | Document |
|-------|----------|
| Customising the product | [CUSTOMIZE.md](CUSTOMIZE.md) |
| Updating a running site | [UPGRADE.md](UPGRADE.md) |
| Security, accessibility and performance results | [SECURITY.md](SECURITY.md) |
