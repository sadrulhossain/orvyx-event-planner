# Trim list (phase EV0)

Removed from the inherited starter so a fresh database holds only this product's tables.

| Module | Removed |
|--------|---------|
| Pricing | model, policy, controller, requests, resource, migration, seeders, tests, admin page and config, portal page and component, menu and section entries |
| FAQ | same set as pricing |
| Blog | posts and categories: models, policies, controllers (including post images), requests, resources, migrations (posts, categories, SEO columns), seeders, tests, admin pages (TipTap editor included), portal list and detail pages, sitemap entries, rich-text columns (the HtmlSanitizer class is kept for event descriptions) |

Kept: services, gallery, testimonials, team, about, contact, users, roles, settings, media.
Migrations were edited in place; no drop migrations exist.
