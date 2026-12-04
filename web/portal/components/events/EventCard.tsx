import Link from 'next/link'
import type { PortalEvent, Settings } from '../../lib/api'
import { formatDate, formatTime } from '../../lib/events'
import { fill, localePath, type Messages } from '../../lib/i18n'
import { Picture } from '../Media'
import { card } from './ui'

/** Availability line of an event card: sold out, closed, or seats left when it is getting full. */
export function availability(event: PortalEvent, messages: Messages, locale: string): string | null {
  const t = messages.events
  if (event.status === 'closed' || !event.registration_open) return new Date(event.ends_at) < new Date() ? t.ended : t.closed
  if (event.seats_left === 0) return t.soldOut
  if (event.seats_left !== null && event.seats_left <= 20) return fill(t.seatsLeft, { n: new Intl.NumberFormat(locale).format(event.seats_left) })

  return null
}

export function EventCard({ event, locale, messages }: { event: PortalEvent; locale: string; settings?: Settings; messages: Messages }) {
  const note = availability(event, messages, locale)
  const href = localePath(locale, `/events/${event.slug}`)

  return (
    <li className={`${card} flex flex-col overflow-hidden`}>
      {event.image ? (
        <Picture image={event.image} sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" className="aspect-[16/9] w-full object-cover" />
      ) : (
        <div aria-hidden="true" className="aspect-[16/9] w-full bg-gradient-to-br from-brand-500 to-accent-400" />
      )}
      <div className="flex flex-1 flex-col gap-2 p-5">
        {event.type && <p className="text-xs font-semibold tracking-widest text-brand-700 uppercase">{event.type.name}</p>}
        <h3 className="text-xl font-bold text-balance">
          <Link href={href} className="after:absolute after:inset-0 hover:text-brand-700">
            {event.title}
          </Link>
        </h3>
        <p className="text-sm text-ink-muted">
          <time dateTime={event.starts_at}>
            {formatDate(event.starts_at, locale)}, {formatTime(event.starts_at, locale)}
          </time>
        </p>
        {event.venue_name && <p className="text-sm text-ink-muted">{event.venue_name}</p>}
        {event.summary && <p className="line-clamp-3 text-ink-muted">{event.summary}</p>}
        {note && <p className="mt-auto pt-2 text-sm font-semibold text-accent-700">{note}</p>}
      </div>
    </li>
  )
}
