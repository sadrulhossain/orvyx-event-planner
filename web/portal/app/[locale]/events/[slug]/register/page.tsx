import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound, redirect } from 'next/navigation'
import { RegisterForm } from '../../../../../components/events/RegisterForm'
import { h1 } from '../../../../../components/events/ui'
import { getEvent, getSettings } from '../../../../../lib/api'
import { formatDate, formatTime } from '../../../../../lib/events'
import { fill, getMessages, isLocale, localePath } from '../../../../../lib/i18n'
import { formatPrice, priceTemplate } from '../../../../../lib/money'
import { pageMetadata } from '../../../../../lib/seo'

type Props = { params: Promise<{ locale: string; slug: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params
  if (!isLocale(locale)) return {}
  const [event, settings] = await Promise.all([getEvent(locale, slug), getSettings(locale)])
  if (!event) return {}

  return { ...pageMetadata({ locale, path: `/events/${slug}/register`, siteName: settings.site_name, title: fill(getMessages(locale).events.form.title, { event: event.title }) }), robots: { index: false } }
}

export default async function RegisterPage({ params }: Props) {
  const { locale, slug } = await params
  if (!isLocale(locale)) notFound()
  const [event, settings] = await Promise.all([getEvent(locale, slug), getSettings(locale)])
  if (!event) notFound()
  if (!event.registration_open) redirect(localePath(locale, `/events/${slug}`))

  const t = getMessages(locale).events
  const tickets = (event.ticket_types ?? [])
    .filter((x) => x.on_sale && x.seats_left !== 0)
    .map((x) => ({ id: x.id, label: x.name, amount: Number(x.price), priceLabel: Number(x.price) === 0 ? t.free : formatPrice(x.price, settings, locale), max: x.seats_left ?? 10 }))

  return (
    <div className="mx-auto max-w-2xl space-y-4 px-4 py-10 sm:py-14">
      <p>
        <Link href={localePath(locale, `/events/${slug}`)} className="text-brand-700 hover:underline">
          {t.back}
        </Link>
      </p>
      <h1 className={h1}>{fill(t.form.title, { event: event.title })}</h1>
      <p className="text-ink-muted">
        {formatDate(event.starts_at, locale)}, {formatTime(event.starts_at, locale)}
        {event.venue_name ? ` · ${event.venue_name}` : ''}
      </p>
      <RegisterForm slug={slug} tickets={tickets} locale={locale} confirmBase={localePath(locale, '/registration')} currencyLabel={priceTemplate(settings)} messages={t.form} />
    </div>
  )
}
