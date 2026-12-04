import Link from 'next/link'
import type { PortalEvent } from '../../lib/api'
import { daysBetween, formatDate, formatTime, monthGrid, monthLabel, shiftMonth, todayKey, weekdayLabels } from '../../lib/events'
import { localePath, type Messages } from '../../lib/i18n'
import { btnGhost } from './ui'

/**
 * Month grid, Sunday first. On a phone the cells only mark days that have events (a dot) and the month's events are
 * listed below the grid, so nothing depends on tiny text; from `sm` up each cell also names its events.
 */
export function EventsCalendar({ month, events, locale, messages, type }: { month: string; events: PortalEvent[]; locale: string; messages: Messages; type?: string }) {
  const t = messages.events
  const byDay = new Map<string, PortalEvent[]>()
  for (const event of events) for (const day of daysBetween(event.starts_at, event.ends_at)) byDay.set(day, [...(byDay.get(day) ?? []), event])
  const today = todayKey()
  const link = (m: string) => localePath(locale, `/events?view=calendar&month=${m}${type ? `&type=${type}` : ''}`)
  const number = new Intl.NumberFormat(locale)

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between gap-2">
        <Link href={link(shiftMonth(month, -1))} className={btnGhost} aria-label={t.prevMonth} rel="prev">
          <span aria-hidden="true" className="rtl:rotate-180">‹</span>
          <span className="sr-only">{t.prevMonth}</span>
        </Link>
        <h2 className="text-center text-xl font-bold" aria-live="polite">
          {monthLabel(month, locale)}
        </h2>
        <Link href={link(shiftMonth(month, 1))} className={btnGhost} aria-label={t.nextMonth} rel="next">
          <span aria-hidden="true" className="rtl:rotate-180">›</span>
          <span className="sr-only">{t.nextMonth}</span>
        </Link>
      </div>

      <div role="grid" aria-label={monthLabel(month, locale)} className="overflow-hidden rounded-lg border border-line bg-surface">
        <div role="row" className="grid grid-cols-7 border-b border-line bg-canvas text-center text-xs font-semibold text-ink-muted sm:text-sm">
          {weekdayLabels(locale).map((d, i) => (
            <div key={i} role="columnheader" className="py-2">
              {d}
            </div>
          ))}
        </div>
        {monthGrid(month).map((week, w) => (
          <div key={w} role="row" className="grid grid-cols-7 border-b border-line last:border-0">
            {week.map((day, i) => {
              const items = day ? (byDay.get(day) ?? []) : []

              return (
                <div key={i} role="gridcell" className={`min-h-12 border-e border-line p-1 last:border-e-0 sm:min-h-24 sm:p-2 ${day ? '' : 'bg-canvas'} ${day === today ? 'bg-brand-50' : ''}`}>
                  {day && (
                    <>
                      <span className={`text-sm ${day === today ? 'font-bold text-brand-700' : 'text-ink-muted'}`}>{number.format(Number(day.slice(8)))}</span>
                      {items.length > 0 && <span aria-hidden="true" className="mx-auto mt-1 block size-2 rounded-full bg-brand-600 sm:hidden" />}
                      <ul className="mt-1 hidden space-y-1 sm:block">
                        {items.slice(0, 3).map((e) => (
                          <li key={e.id}>
                            <Link href={localePath(locale, `/events/${e.slug}`)} className="block truncate rounded bg-brand-100 px-1.5 py-0.5 text-xs font-medium text-brand-800 hover:bg-brand-200">
                              {e.title}
                            </Link>
                          </li>
                        ))}
                        {items.length > 3 && <li className="text-xs text-ink-muted">+{number.format(items.length - 3)}</li>}
                      </ul>
                    </>
                  )}
                </div>
              )
            })}
          </div>
        ))}
      </div>

      <section aria-labelledby="month-events" className="space-y-3">
        <h3 id="month-events" className="text-lg font-semibold">
          {t.monthEvents}
        </h3>
        {events.length === 0 ? (
          <p className="text-ink-muted">{t.noneThisMonth}</p>
        ) : (
          <ul className="divide-y divide-line rounded-lg border border-line bg-surface">
            {events.map((e) => (
              <li key={e.id}>
                <Link href={localePath(locale, `/events/${e.slug}`)} className="flex flex-col gap-0.5 px-4 py-3 hover:bg-brand-50">
                  <span className="font-semibold">{e.title}</span>
                  <span className="text-sm text-ink-muted">
                    {formatDate(e.starts_at, locale)}, {formatTime(e.starts_at, locale)}
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  )
}
