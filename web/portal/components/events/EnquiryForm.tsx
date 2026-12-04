'use client'

import { useState, type FormEvent } from 'react'
import type { Messages } from '../../lib/i18n'
import { btnPrimary, control } from './ui'

const empty = { name: '', phone: '', email: '', event_type_id: '', event_date: '', guests: '', budget: '', message: '', website: '' }

/** Enquiry form for a custom event; posts to /api/enquiry (relayed to the API). Same honeypot as the contact form. */
export function EnquiryForm({ types, messages }: { types: { id: number; name: string }[]; messages: Messages['enquiryPage'] }) {
  const [values, setValues] = useState(empty)
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [notice, setNotice] = useState('')
  const [status, setStatus] = useState<'idle' | 'sending' | 'success'>('idle')
  const set = (name: keyof typeof empty) => (value: string) => setValues((v) => ({ ...v, [name]: value }))

  async function submit(event: FormEvent) {
    event.preventDefault()
    setStatus('sending')
    setErrors({})
    setNotice('')

    try {
      const response = await fetch('/api/enquiry', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          name: values.name,
          phone: values.phone,
          email: values.email || null,
          event_type_id: values.event_type_id ? Number(values.event_type_id) : null,
          event_date: values.event_date || null,
          guests: values.guests ? Number(values.guests) : null,
          budget: values.budget ? Number(values.budget) : null,
          message: values.message,
          website: values.website || undefined,
        }),
      })

      if (response.ok) {
        setValues(empty)
        setStatus('success')

        return
      }

      const body = (await response.json().catch(() => ({}))) as { error?: { details?: Record<string, string[]> } }
      const details = body.error?.details ?? {}
      setErrors(Object.fromEntries(Object.entries(details).map(([field, list]) => [field, list[0] ?? ''])))
      setNotice(response.status === 429 ? messages.errorThrottle : response.status === 422 ? messages.errorFields : messages.errorGeneric)
    } catch {
      setNotice(messages.errorGeneric)
    }
    setStatus('idle')
  }

  if (status === 'success') {
    return (
      <div role="status" className="space-y-4 rounded-md border border-success bg-surface p-5">
        <p className="text-success">{messages.success}</p>
        <button type="button" className="rounded-md border border-line px-4 py-2 hover:bg-brand-50" onClick={() => setStatus('idle')}>
          {messages.another}
        </button>
      </div>
    )
  }

  const input = (name: 'name' | 'phone' | 'email' | 'event_date' | 'guests' | 'budget', label: string, type = 'text', extra: Record<string, unknown> = {}) => (
    <div className="space-y-1">
      <label htmlFor={`enq-${name}`} className="block text-sm text-ink-muted">
        {label}
      </label>
      <input id={`enq-${name}`} name={name} type={type} aria-invalid={errors[name] ? true : undefined} className={control} value={values[name]} onChange={(e) => set(name)(e.target.value)} {...extra} />
      {errors[name] && <p className="text-sm text-danger">{errors[name]}</p>}
    </div>
  )

  return (
    <form onSubmit={submit} noValidate className="space-y-4">
      {notice && (
        <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-danger">
          {notice}
        </p>
      )}
      {input('name', messages.name, 'text', { required: true, autoComplete: 'name' })}
      {input('phone', messages.phone, 'tel', { required: true, autoComplete: 'tel', inputMode: 'tel' })}
      {input('email', messages.email, 'email', { autoComplete: 'email' })}

      <div className="space-y-1">
        <label htmlFor="enq-type" className="block text-sm text-ink-muted">
          {messages.type}
        </label>
        <select id="enq-type" className={control} value={values.event_type_id} onChange={(e) => set('event_type_id')(e.target.value)}>
          <option value="">{messages.typeAny}</option>
          {types.map((t) => (
            <option key={t.id} value={t.id}>
              {t.name}
            </option>
          ))}
        </select>
      </div>

      <div className="grid gap-4 sm:grid-cols-3">
        {input('event_date', messages.date, 'date')}
        {input('guests', messages.guests, 'number', { min: 1, inputMode: 'numeric' })}
        {input('budget', messages.budget, 'number', { min: 0, inputMode: 'numeric' })}
      </div>

      <div className="space-y-1">
        <label htmlFor="enq-message" className="block text-sm text-ink-muted">
          {messages.message}
        </label>
        <textarea id="enq-message" name="message" rows={5} required aria-invalid={errors.message ? true : undefined} className={control} value={values.message} onChange={(e) => set('message')(e.target.value)} />
        {errors.message && <p className="text-sm text-danger">{errors.message}</p>}
      </div>

      <div aria-hidden="true" className="absolute -start-[9999px] h-0 w-0 overflow-hidden">
        <label htmlFor="enq-website">Website</label>
        <input id="enq-website" name="website" type="text" tabIndex={-1} autoComplete="off" value={values.website} onChange={(e) => set('website')(e.target.value)} />
      </div>

      <button type="submit" disabled={status === 'sending'} className={`${btnPrimary} w-full sm:w-auto disabled:opacity-60`}>
        {status === 'sending' ? messages.sending : messages.send}
      </button>
    </form>
  )
}
