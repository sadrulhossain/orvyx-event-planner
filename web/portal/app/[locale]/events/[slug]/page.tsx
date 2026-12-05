import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { availability } from '../../../../components/events/EventCard'
import { btnGhost, btnPrimary, card, h1 } from '../../../../components/events/ui'
import { JsonLd } from '../../../../components/JsonLd'
import { Picture } from '../../../../components/Media'
import { getEvent, getSettings, type PortalEvent } from '../../../../lib/api'
import { dayKey, formatDate, formatTime } from '../../../../lib/events'
import { getMessages, isLocale, localePath } from '../../../../lib/i18n'
import { formatPrice } from '../../../../lib/money'
import { absolute, pageMetadata } from '../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  if (!isLocale(locale)) return {}
  const [event, settings] = await Promise.all([getEvent(locale, slug), getSettings(locale)])
  if (!event) return {}

  return pageMetadata({ locale, path: `/events/${slug}`, siteName: settings.site_name, title: event.title, description: event.summary, image: event.image?.url })
}

/** schema.org Event: start and end are ISO instants; offers only for tickets on sale. */
function eventJsonLd(event: PortalEvent, locale: string, currency: string | null | undefined): Record<string, unknown> {
  return {
    '@context': 'https://schema.org',
    '@type': 'Event',
    name: event.title,
    description: event.summary ?? undefined,
    startDate: event.starts_at,
    endDate: event.ends_at,
    eventStatus: 'https://schema.org/EventScheduled',
    eventAttendanceMode: 'https://schema.org/OfflineEventAttendanceMode',
    url: absolute(localePath(locale, `/events/${event.slug}`)),
    image: event.image?.url,
    location: event.venue_name ? { '@type': 'Place', name: event.venue_name, address: event.venue_address ?? undefined } : undefined,
    offers: (event.ticket_types ?? []).filter((x) => x.on_sale).map((x) => ({ '@type': 'Offer', name: x.name, price: x.price, priceCurrency: currency ?? 'BDT', availability: x.seats_left === 0 ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock' })),
  }
}

export default async function EventPage({ params }: Props) {
  const { locale, slug } = await params
  if (!isLocale(locale)) notFound()
  const [event, settings] = await Promise.all([getEvent(locale, slug), getSettings(locale)])
  if (!event) notFound()

  const messages = getMessages(locale)
  const t = messages.events
  const note = availability(event, messages, locale)
  const tickets = event.ticket_types ?? []
  const sessions = event.sessions ?? []
  const speakers = event.speakers ?? []
  const photos = (event.gallery ?? []).filter((g) => g.image)
  const soldOut = event.seats_left === 0 || !tickets.some((x) => x.on_sale && x.seats_left !== 0)
  // A full event still takes registrations: they go on the waiting list.
  const bookable = event.registration_open && tickets.some((x) => x.on_sale)
  const byDay = new Map<string, typeof sessions>()
  for (const s of sessions) byDay.set(dayKey(s.starts_at), [...(byDay.get(dayKey(s.starts_at)) ?? []), s])
  const speakerName = (id: number | null) => speakers.find((x) => x.id === id)?.name
  const registerHref = localePath(locale, `/events/${event.slug}/register`)
  const h2 = 'text-2xl font-bold'
  const sameDay = dayKey(event.starts_at) === dayKey(event.ends_at)

  return (
    <article>
      <JsonLd data={eventJsonLd(event, locale, settings.currency)} />
      <header className="relative isolate overflow-hidden bg-night text-white">
        {event.image && <Picture image={event.image} sizes="100vw" loading="eager" className="absolute inset-0 -z-10 size-full object-cover opacity-40" />}
        <div className="mx-auto max-w-6xl space-y-4 px-4 py-12 sm:py-20">
          {event.type && <p className="text-sm font-semibold tracking-widest text-white/80 uppercase">{event.type.name}</p>}
          <h1 className={`${h1} text-white`}>{event.title}</h1>
          <p className="text-lg text-white/90">
            <time dateTime={event.starts_at}>
              {formatDate(event.starts_at, locale)}, {formatTime(event.starts_at, locale)}
            </time>
            {' - '}
            <time dateTime={event.ends_at}>{sameDay ? formatTime(event.ends_at, locale) : `${formatDate(event.ends_at, locale)}, ${formatTime(event.ends_at, locale)}`}</time>
          </p>
          {event.venue_name && <p className="text-white/80">{event.venue_name}</p>}
          <div className="flex flex-wrap items-center gap-4 pt-2">
            {bookable ? (
              <Link href={registerHref} className="inline-flex items-center justify-center rounded-full bg-white px-7 py-3.5 font-semibold text-brand-800 shadow-lift transition hover:bg-brand-50">
                {soldOut ? t.joinWaitlist : t.register}
              </Link>
            ) : (
              <p className="rounded-full bg-white/15 px-5 py-2 font-semibold">{note ?? t.closed}</p>
            )}
            {bookable && !soldOut && note && <p className="font-semibold text-white/90">{note}</p>}
          </div>
        </div>
      </header>

      <div className="mx-auto grid max-w-6xl gap-12 px-4 py-10 sm:py-14 lg:grid-cols-[2fr_1fr]">
        <div className="space-y-12">
          {(event.description || event.summary) && (
            <section aria-labelledby="about">
              <h2 id="about" className={h2}>
                {t.about}
              </h2>
              {event.description ? (
                // Rich text from the admin editor. The API sanitises it on every write (HtmlSanitizer), so it is safe to render as HTML.
                <div
                  className="mt-3 space-y-3 text-ink-muted [&_a]:text-brand-700 [&_a]:underline [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-ink [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
                  dangerouslySetInnerHTML={{ __html: event.description }}
                />
              ) : (
                <p className="mt-3 whitespace-pre-line text-ink-muted">{event.summary}</p>
              )}
            </section>
          )}

          {byDay.size > 0 && (
            <section aria-labelledby="schedule">
              <h2 id="schedule" className={h2}>
                {t.schedule}
              </h2>
              <div className="mt-4 space-y-6">
                {[...byDay.entries()].map(([day, items]) => (
                  <div key={day}>
                    <h3 className="font-semibold text-brand-700">{formatDate(`${day}T12:00:00+06:00`, locale)}</h3>
                    <ol className="mt-2 divide-y divide-line rounded-lg border border-line bg-surface">
                      {items.map((s) => (
                        <li key={s.id} className="grid gap-1 px-4 py-3 sm:grid-cols-[9rem_1fr] sm:gap-4">
                          <p className="text-sm font-semibold">
                            {formatTime(s.starts_at, locale)} - {formatTime(s.ends_at, locale)}
                          </p>
                          <div>
                            <p className="font-semibold">{s.title}</p>
                            {(speakerName(s.speaker_id) || s.room) && (
                              <p className="text-sm text-ink-muted">{[speakerName(s.speaker_id) ? t.spBy.replace('{name}', speakerName(s.speaker_id)!) : null, s.room ? `${t.room}: ${s.room}` : null].filter(Boolean).join(' · ')}</p>
                            )}
                            {s.description && <p className="mt-1 text-sm text-ink-muted">{s.description}</p>}
                          </div>
                        </li>
                      ))}
                    </ol>
                  </div>
                ))}
              </div>
            </section>
          )}

          {speakers.length > 0 && (
            <section aria-labelledby="speakers">
              <h2 id="speakers" className={h2}>
                {t.speakers}
              </h2>
              <ul className="mt-4 grid gap-4 sm:grid-cols-2">
                {speakers.map((s) => (
                  <li key={s.id} className={`${card} flex gap-4 p-4`}>
                    {s.image ? (
                      <Picture image={s.image} sizes="80px" className="size-20 shrink-0 rounded-full object-cover" />
                    ) : (
                      <span aria-hidden="true" className="flex size-20 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-700 text-2xl font-bold text-white">
                        {s.name.charAt(0).toUpperCase()}
                      </span>
                    )}
                    <div>
                      <h3 className="font-bold">{s.name}</h3>
                      {s.role && <p className="text-sm font-medium text-brand-700">{s.role}</p>}
                      {s.bio && <p className="mt-1 text-sm text-ink-muted">{s.bio}</p>}
                    </div>
                  </li>
                ))}
              </ul>
            </section>
          )}

          {photos.length > 0 && (
            <section aria-labelledby="photos">
              <h2 id="photos" className={h2}>
                {t.photos}
              </h2>
              <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                {photos.map((g) => (
                  <li key={g.id} className="overflow-hidden rounded-lg border border-line">
                    <Picture image={g.image!} alt={g.title ?? g.caption ?? ''} sizes="(min-width: 640px) 25vw, 50vw" className="aspect-square w-full object-cover" />
                  </li>
                ))}
              </ul>
            </section>
          )}
        </div>

        <aside className="space-y-8" aria-label={t.venue}>
          <section aria-labelledby="venue" className={`${card} space-y-2 p-5`}>
            <h2 id="venue" className="text-xl font-bold">
              {t.venue}
            </h2>
            {event.venue_name && <p className="font-semibold">{event.venue_name}</p>}
            {event.venue_address && <p className="whitespace-pre-line text-ink-muted">{event.venue_address}</p>}
            {event.venue_map_url && (
              <a href={event.venue_map_url} target="_blank" rel="noopener noreferrer" className={`${btnGhost} mt-2`}>
                {t.viewMap}
              </a>
            )}
          </section>

          <section aria-labelledby="tickets" className={`${card} space-y-3 p-5`}>
            <h2 id="tickets" className="text-xl font-bold">
              {t.tickets}
            </h2>
            {tickets.length === 0 ? (
              <p className="text-ink-muted">{t.onSale}</p>
            ) : (
              <ul className="divide-y divide-line">
                {tickets.map((x) => (
                  <li key={x.id} className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div>
                      <p className="font-semibold">{x.name}</p>
                      {x.description && <p className="text-sm text-ink-muted">{x.description}</p>}
                      {(!x.on_sale || x.seats_left === 0) && <p className="text-sm font-semibold text-accent-700">{x.seats_left === 0 ? t.soldOut : t.onSale}</p>}
                    </div>
                    <p className="shrink-0 font-bold">{Number(x.price) === 0 ? t.free : formatPrice(x.price, settings, locale)}</p>
                  </li>
                ))}
              </ul>
            )}
            {bookable && (
              <Link href={registerHref} className={`${btnPrimary} w-full`}>
                {soldOut ? t.joinWaitlist : t.register}
              </Link>
            )}
          </section>
        </aside>
      </div>
    </article>
  )
}
