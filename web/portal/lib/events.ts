/** Events happen in one place: every date the site shows is in this timezone whatever the visitor's or the server's. */
export const EVENT_TZ = 'Asia/Dhaka'

export function formatDate(iso: string, locale: string, style: 'long' | 'short' = 'long'): string {
  return new Intl.DateTimeFormat(locale, { timeZone: EVENT_TZ, weekday: style === 'long' ? 'long' : undefined, day: 'numeric', month: style === 'long' ? 'long' : 'short', year: 'numeric' }).format(new Date(iso))
}

export function formatTime(iso: string, locale: string): string {
  return new Intl.DateTimeFormat(locale, { timeZone: EVENT_TZ, hour: 'numeric', minute: '2-digit' }).format(new Date(iso))
}

/** "YYYY-MM-DD" of an instant in the event timezone. */
export function dayKey(iso: string | Date): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: EVENT_TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(iso))
}

export const todayKey = (): string => dayKey(new Date())

/** Every day key from the start's day to the end's day, for events that run over several days. */
export function daysBetween(startIso: string, endIso: string): string[] {
  const days: string[] = []
  const end = dayKey(endIso)
  for (let d = new Date(`${dayKey(startIso)}T00:00:00Z`); dayKey(d) <= end && days.length < 62; d = new Date(d.getTime() + 86_400_000)) {
    days.push(d.toISOString().slice(0, 10))
  }

  return days
}

export const isMonth = (value: string | undefined): value is string => /^\d{4}-(0[1-9]|1[0-2])$/.test(value ?? '')

export function shiftMonth(month: string, by: number): string {
  const [y, m] = month.split('-').map(Number) as [number, number]
  const d = new Date(Date.UTC(y, m - 1 + by, 1))

  return d.toISOString().slice(0, 7)
}

/** Weeks (Sunday first) of day keys covering `month`; days outside it are null. */
export function monthGrid(month: string): (string | null)[][] {
  const [y, m] = month.split('-').map(Number) as [number, number]
  const first = new Date(Date.UTC(y, m - 1, 1))
  const count = new Date(Date.UTC(y, m, 0)).getUTCDate()
  const cells: (string | null)[] = [...Array<null>(first.getUTCDay()).fill(null), ...Array.from({ length: count }, (_, i) => `${month}-${String(i + 1).padStart(2, '0')}`)]
  while (cells.length % 7) cells.push(null)

  return Array.from({ length: cells.length / 7 }, (_, i) => cells.slice(i * 7, i * 7 + 7))
}

export function monthLabel(month: string, locale: string): string {
  return new Intl.DateTimeFormat(locale, { timeZone: 'UTC', month: 'long', year: 'numeric' }).format(new Date(`${month}-01T00:00:00Z`))
}

/** Short weekday names, Sunday first, in the page language. */
export function weekdayLabels(locale: string): string[] {
  return Array.from({ length: 7 }, (_, i) => new Intl.DateTimeFormat(locale, { timeZone: 'UTC', weekday: 'short' }).format(new Date(Date.UTC(2023, 0, 1 + i))))
}
