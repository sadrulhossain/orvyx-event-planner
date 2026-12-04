import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { EventCard } from '../../../components/events/EventCard'
import { EventsCalendar } from '../../../components/events/EventsCalendar'
import { h1, wrap } from '../../../components/events/ui'
import { getEvents, getEventTypes, getSettings } from '../../../lib/api'
import { isMonth } from '../../../lib/events'
import { dayKey } from '../../../lib/events'
import { getMessages, isLocale, localePath } from '../../../lib/i18n'
import { pageMetadata } from '../../../lib/seo'

type Props = { params: Promise<{ locale: string }>; searchParams: Promise<{ type?: string; view?: string; month?: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}
  const settings = await getSettings(locale)
  const t = getMessages(locale).events

  return pageMetadata({ locale, path: '/events', siteName: settings.site_name, title: t.title, description: t.intro })
}

export default async function EventsPage({ params, searchParams }: Props) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()
  const query = await searchParams
  const messages = getMessages(locale)
  const t = messages.events
  const calendar = query.view === 'calendar'
  const month = isMonth(query.month) ? query.month : dayKey(new Date()).slice(0, 7)

  const types = await getEventTypes(locale)
  const type = types.some((x) => x.slug === query.type) ? query.type : undefined
  const events = await getEvents(locale, { ...(type ? { type } : {}), ...(calendar ? { month } : {}) })

  const href = (extra: Record<string, string | undefined>) => {
    const params = new URLSearchParams(Object.entries({ type, ...(calendar ? { view: 'calendar', month } : {}), ...extra }).filter((e): e is [string, string] => Boolean(e[1])))
    const qs = params.toString()

    return localePath(locale, '/events') + (qs ? `?${qs}` : '')
  }
  const pill = (active: boolean) => `rounded-full border px-4 py-1.5 text-sm font-medium ${active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-surface hover:bg-brand-50'}`

  return (
    <div className={wrap}>
      <h1 className={h1}>{t.title}</h1>
      <p className="mt-3 text-ink-muted">{t.intro}</p>

      <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
        <nav aria-label={t.filterLabel} className="flex flex-wrap gap-2">
          <Link href={href({ type: undefined })} className={pill(!type)} aria-current={!type ? 'true' : undefined}>
            {t.all}
          </Link>
          {types.map((x) => (
            <Link key={x.id} href={href({ type: x.slug })} className={pill(type === x.slug)} aria-current={type === x.slug ? 'true' : undefined}>
              {x.name}
            </Link>
          ))}
        </nav>
        <nav aria-label={t.viewLabel} className="flex gap-2">
          <Link href={localePath(locale, `/events${type ? `?type=${type}` : ''}`)} className={pill(!calendar)} aria-current={!calendar ? 'true' : undefined}>
            {t.list}
          </Link>
          <Link href={localePath(locale, `/events?view=calendar&month=${month}${type ? `&type=${type}` : ''}`)} className={pill(calendar)} aria-current={calendar ? 'true' : undefined}>
            {t.calendar}
          </Link>
        </nav>
      </div>

      <div className="mt-8">
        {calendar ? (
          <EventsCalendar month={month} events={events} locale={locale} messages={messages} type={type} />
        ) : events.length === 0 ? (
          <p className="text-ink-muted">{t.empty}</p>
        ) : (
          <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {events.map((e) => (
              <EventCard key={e.id} event={e} locale={locale} messages={messages} />
            ))}
          </ul>
        )}
      </div>
    </div>
  )
}
