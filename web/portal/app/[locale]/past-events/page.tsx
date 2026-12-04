import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { EventCard } from '../../../components/events/EventCard'
import { h1, wrap } from '../../../components/events/ui'
import { Picture } from '../../../components/Media'
import { getEvents, getList, getSettings, type GalleryItem } from '../../../lib/api'
import { getMessages, isLocale } from '../../../lib/i18n'
import { pageMetadata } from '../../../lib/seo'

type Props = { params: Promise<{ locale: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}
  const settings = await getSettings(locale)
  const t = getMessages(locale).pastPage

  return pageMetadata({ locale, path: '/past-events', siteName: settings.site_name, title: t.title, description: t.intro })
}

/** Events that have ended, newest first, and the photos that belong to events. */
export default async function PastEventsPage({ params }: Props) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()
  const messages = getMessages(locale)
  const t = messages.pastPage
  const [events, gallery] = await Promise.all([getEvents(locale, { when: 'past' }), getList<GalleryItem & { event_id: number | null }>(locale, 'gallery')])
  const photos = gallery.filter((g) => g.event_id !== null && g.image)

  return (
    <div className={wrap}>
      <h1 className={h1}>{t.title}</h1>
      <p className="mt-3 text-ink-muted">{t.intro}</p>

      {events.length === 0 ? (
        <p className="mt-8 text-ink-muted">{t.empty}</p>
      ) : (
        <ul className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {events.map((e) => (
            <EventCard key={e.id} event={e} locale={locale} messages={messages} />
          ))}
        </ul>
      )}

      {photos.length > 0 && (
        <section aria-labelledby="past-photos" className="mt-14">
          <h2 id="past-photos" className="text-2xl font-bold">
            {t.photos}
          </h2>
          <ul className="mt-5 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-4">
            {photos.map((g) => (
              <li key={g.id} className="overflow-hidden rounded-lg border border-line shadow-soft">
                <Picture image={g.image!} alt={g.title ?? g.caption ?? ''} sizes="(min-width: 768px) 25vw, 50vw" className="aspect-square w-full object-cover" />
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  )
}
