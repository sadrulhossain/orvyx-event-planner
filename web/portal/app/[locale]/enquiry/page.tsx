import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { EnquiryForm } from '../../../components/events/EnquiryForm'
import { h1 } from '../../../components/events/ui'
import { getEventTypes, getSettings } from '../../../lib/api'
import { getMessages, isLocale } from '../../../lib/i18n'
import { pageMetadata } from '../../../lib/seo'

type Props = { params: Promise<{ locale: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params
  if (!isLocale(locale)) return {}
  const settings = await getSettings(locale)
  const t = getMessages(locale).enquiryPage

  return pageMetadata({ locale, path: '/enquiry', siteName: settings.site_name, title: t.title, description: t.intro })
}

export default async function EnquiryPage({ params }: Props) {
  const { locale } = await params
  if (!isLocale(locale)) notFound()
  const t = getMessages(locale).enquiryPage
  const types = await getEventTypes(locale)

  return (
    <div className="mx-auto max-w-2xl space-y-4 px-4 py-10 sm:py-14">
      <h1 className={h1}>{t.title}</h1>
      <p className="text-ink-muted">{t.intro}</p>
      <EnquiryForm types={types.map((x) => ({ id: x.id, name: x.name }))} messages={t} />
    </div>
  )
}
