import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { btnPrimary, h1 } from '../../../../components/events/ui'
import { getRegistration } from '../../../../lib/api'
import { formatDate, formatTime } from '../../../../lib/events'
import { getMessages, isLocale, localePath } from '../../../../lib/i18n'

type Props = { params: Promise<{ locale: string; code: string }> }

// A confirmation is private and changes when staff confirm payment: never cached, never indexed.
export const dynamic = 'force-dynamic'

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}

  return { title: getMessages(locale).events.confirm.titleConfirmed, robots: { index: false, follow: false } }
}

export default async function ConfirmationPage({ params }: Props) {
  const { locale, code } = await params
  if (!isLocale(locale)) notFound()
  const t = getMessages(locale).events.confirm
  const registration = /^EV-[A-Z2-9]{8}$/.test(code) ? await getRegistration(locale, code) : null
  if (!registration) notFound()

  const pending = registration.status === 'pending'
  const cancelled = registration.status === 'cancelled'
  const waiting = registration.status === 'waiting'
  const ticket = !cancelled && !waiting
  const row = 'flex flex-wrap justify-between gap-2 py-2'

  return (
    <div className="mx-auto max-w-2xl space-y-6 px-4 py-10 sm:py-14">
      <h1 className={h1}>{waiting ? t.titleWaiting : pending ? t.titlePending : t.titleConfirmed}</h1>
      <p role="status" className="text-ink-muted">
        {cancelled ? t.cancelled : waiting ? t.waiting : pending ? t.pending : t.confirmed}
      </p>

      <div className="rounded-lg border border-line bg-surface p-6 text-center shadow-soft">
        <p className="text-sm font-semibold tracking-widest text-brand-700 uppercase">{t.code}</p>
        <p className="mt-1 font-mono text-3xl font-extrabold tracking-wider" translate="no">
          {registration.reference_code}
        </p>
        <p className="mt-2 text-sm text-ink-muted">{t.keep}</p>
      </div>

      {ticket && (
        <div className="flex flex-col items-center gap-3 rounded-lg border border-line bg-white p-6 text-center shadow-soft">
          <p className="text-sm font-semibold tracking-widest text-brand-700 uppercase">{t.ticket}</p>
          {/* eslint-disable-next-line @next/next/no-img-element -- a generated SVG from our own route handler */}
          <img src={`/api/registration/${registration.reference_code}/ticket`} alt={t.qrAlt} width={232} height={232} className="size-58" />
          <a href={`/api/registration/${registration.reference_code}/calendar`} className="font-semibold text-brand-700 hover:underline">
            {t.calendar}
          </a>
        </div>
      )}

      <dl className="divide-y divide-line rounded-lg border border-line bg-surface px-4">
        <div className={row}>
          <dt className="text-ink-muted">{t.event}</dt>
          <dd className="font-semibold">
            <Link href={localePath(locale, `/events/${registration.event.slug}`)} className="hover:underline">
              {registration.event.title}
            </Link>
            <span className="block text-sm font-normal text-ink-muted">
              {formatDate(registration.event.starts_at, locale)}, {formatTime(registration.event.starts_at, locale)}
            </span>
          </dd>
        </div>
        <div className={row}>
          <dt className="text-ink-muted">{t.name}</dt>
          <dd className="font-semibold">{registration.name}</dd>
        </div>
        <div className={row}>
          <dt className="text-ink-muted">{t.tickets}</dt>
          <dd className="font-semibold">
            {new Intl.NumberFormat(locale).format(registration.quantity)} x {registration.ticket_type.name}
          </dd>
        </div>
        <div className={row}>
          <dt className="text-ink-muted">{t.status}</dt>
          <dd className="font-semibold">{t.statuses[registration.status]}</dd>
        </div>
      </dl>

      <Link href={localePath(locale, '/events')} className={btnPrimary}>
        {t.browse}
      </Link>
    </div>
  )
}
