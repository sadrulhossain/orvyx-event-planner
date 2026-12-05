'use client'

import { useState, type FormEvent } from 'react'
import { useRouter } from 'next/navigation'
import type { Messages } from '../../lib/i18n'
import { btnPrimary, control } from './ui'

export interface TicketOption {
  id: number
  label: string
  /** Price already formatted for the page language; `free` tickets are confirmed at once. */
  priceLabel: string
  amount: number
  max: number
}

type Form = Messages['events']['form']

/**
 * Registration form. Posts to /api/events/<slug>/register (relayed to the API) and moves to the confirmation page
 * with the reference code. `website` is the honeypot, as on the contact form.
 */
export function RegisterForm({ slug, tickets, locale, confirmBase, currencyLabel, messages }: { slug: string; tickets: TicketOption[]; locale: string; confirmBase: string; currencyLabel: string; messages: Form }) {
  const router = useRouter()
  const [values, setValues] = useState({ ticket: String(tickets[0]?.id ?? ''), quantity: '1', name: '', phone: '', email: '', website: '' })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [notice, setNotice] = useState('')
  const [sending, setSending] = useState(false)
  const set = (name: keyof typeof values) => (value: string) => setValues((v) => ({ ...v, [name]: value }))

  const ticket = tickets.find((t) => String(t.id) === values.ticket)
  const quantity = Math.max(1, Number.parseInt(values.quantity, 10) || 1)
  const total = ticket ? ticket.amount * quantity : 0
  // More tickets than are left: the registration joins the waiting list and holds no seats.
  const waitlist = ticket !== undefined && quantity > ticket.max

  async function submit(event: FormEvent) {
    event.preventDefault()
    setSending(true)
    setErrors({})
    setNotice('')

    try {
      const response = await fetch(`/api/events/${encodeURIComponent(slug)}/register`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ticket_type_id: Number(values.ticket), quantity, name: values.name, phone: values.phone, email: values.email, lang: locale, join_waitlist: waitlist || undefined, website: values.website || undefined }),
      })

      if (response.ok) {
        const code = ((await response.json()) as { data: { reference_code: string } }).data.reference_code
        router.push(`${confirmBase}/${code}`)

        return
      }

      const body = (await response.json().catch(() => ({}))) as { error?: { details?: Record<string, string[]> } }
      const details = body.error?.details ?? {}
      setErrors(Object.fromEntries(Object.entries(details).map(([field, list]) => [field, list[0] ?? ''])))
      setNotice(response.status === 429 ? messages.errorThrottle : details.quantity || details.ticket_type_id ? messages.errorSeats : response.status === 422 ? messages.errorFields : messages.errorGeneric)
    } catch {
      setNotice(messages.errorGeneric)
    }
    setSending(false)
  }

  const field = (name: 'name' | 'phone' | 'email', label: string, type: string, autoComplete: string) => (
    <div className="space-y-1">
      <label htmlFor={`reg-${name}`} className="block text-sm text-ink-muted">
        {label}
      </label>
      <input
        id={`reg-${name}`}
        name={name}
        type={type}
        autoComplete={autoComplete}
        inputMode={name === 'phone' ? 'tel' : undefined}
        required
        aria-invalid={errors[name] ? true : undefined}
        aria-describedby={errors[name] ? `reg-${name}-error` : undefined}
        className={control}
        value={values[name]}
        onChange={(e) => set(name)(e.target.value)}
      />
      {errors[name] && (
        <p id={`reg-${name}-error`} className="text-sm text-danger">
          {errors[name]}
        </p>
      )}
    </div>
  )

  if (tickets.length === 0) return <p className="text-ink-muted">{messages.noTickets}</p>

  return (
    <form onSubmit={submit} noValidate className="space-y-4" aria-describedby={notice ? 'reg-notice' : undefined}>
      {notice && (
        <p id="reg-notice" role="alert" className="rounded-md border border-danger bg-surface p-3 text-danger">
          {notice}
        </p>
      )}

      <div className="space-y-1">
        <label htmlFor="reg-ticket" className="block text-sm text-ink-muted">
          {messages.ticket}
        </label>
        <select id="reg-ticket" className={control} value={values.ticket} onChange={(e) => set('ticket')(e.target.value)}>
          {tickets.map((t) => (
            <option key={t.id} value={t.id}>
              {t.label} ({t.priceLabel})
            </option>
          ))}
        </select>
      </div>

      <div className="space-y-1">
        <label htmlFor="reg-quantity" className="block text-sm text-ink-muted">
          {messages.quantity}
        </label>
        <input
          id="reg-quantity"
          name="quantity"
          type="number"
          inputMode="numeric"
          min={1}
          max={10}
          required
          aria-invalid={errors.quantity ? true : undefined}
          className={`${control} max-w-32`}
          value={values.quantity}
          onChange={(e) => set('quantity')(e.target.value)}
        />
        {errors.quantity && <p className="text-sm text-danger">{errors.quantity}</p>}
      </div>

      {field('name', messages.name, 'text', 'name')}
      {field('phone', messages.phone, 'tel', 'tel')}
      {field('email', messages.email, 'email', 'email')}

      <div aria-hidden="true" className="absolute -start-[9999px] h-0 w-0 overflow-hidden">
        <label htmlFor="reg-website">Website</label>
        <input id="reg-website" name="website" type="text" tabIndex={-1} autoComplete="off" value={values.website} onChange={(e) => set('website')(e.target.value)} />
      </div>

      {waitlist && (
        <p role="status" className="rounded-md border border-line bg-surface p-3 text-ink">
          {messages.waitlistNote}
        </p>
      )}
      <p className="text-sm text-ink-muted">{ticket && ticket.amount > 0 ? messages.paidNote : messages.freeNote}</p>
      {ticket && ticket.amount > 0 && (
        <p className="text-lg font-semibold">
          {messages.total}: {currencyLabel.replace('{amount}', new Intl.NumberFormat(locale, { maximumFractionDigits: 2 }).format(total))}
        </p>
      )}

      <button type="submit" disabled={sending} className={`${btnPrimary} w-full sm:w-auto disabled:opacity-60`}>
        {sending ? messages.sending : waitlist ? messages.submitWaitlist : messages.submit}
      </button>
    </form>
  )
}
