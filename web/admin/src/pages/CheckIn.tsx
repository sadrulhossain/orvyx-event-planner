import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { api } from '../api'
import { FormField } from '../components/FormField'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { bdt, type Registration } from '../eventsConfig'
import type { Listing } from '../types'
import { problem } from './Registrations'

interface EventRow {
  id: number
  title: string
  starts_at: string
  ends_at: string
}

/** Door screen: pick the event, type a reference code or phone number, mark the person as arrived. */
export function CheckInPage() {
  const queryClient = useQueryClient()
  const [eventId, setEventId] = useState('')
  const [term, setTerm] = useState('')
  const q = term.trim()

  const events = useQuery({
    queryKey: ['events', 'checkin'],
    queryFn: async () => ((await api.request('GET', '/v1/events', { query: { status: 'published' } })) as { data: EventRow[] }).data,
  })

  // Default to the event that is on now, else the next one to start, else the latest.
  useEffect(() => {
    if (eventId || !events.data?.length) return
    const now = Date.now()
    const sorted = [...events.data].sort((a, b) => +new Date(a.starts_at) - +new Date(b.starts_at))
    const pick = sorted.find((e) => +new Date(e.ends_at) >= now) ?? sorted[sorted.length - 1]!
    setEventId(String(pick.id))
  }, [events.data, eventId])

  const useCount = (extra: Record<string, string>) =>
    useQuery({
      queryKey: ['registrations', 'count', eventId, extra],
      enabled: eventId !== '',
      queryFn: async () => ((await api.request('GET', '/v1/registrations', { query: { event_id: eventId, ...extra } })) as Listing<Registration>).meta?.total ?? 0,
    })
  const confirmed = useCount({ status: 'confirmed' })
  const arrived = useCount({ status: 'confirmed', checked_in: '1' })

  const results = useQuery({
    queryKey: ['registrations', 'checkin', eventId, q],
    enabled: eventId !== '' && q.length >= 3,
    queryFn: async () => ((await api.request('GET', '/v1/registrations', { query: { event_id: eventId, q } })) as Listing<Registration>).data,
  })

  const arrive = useMutation({
    mutationFn: ({ id, undo, confirm }: { id: number; undo?: boolean; confirm?: boolean }) =>
      api.request('PATCH', `/v1/registrations/${id}`, { body: { checked_in: !undo, ...(confirm ? { status: 'confirmed' } : {}) } }),
    onSuccess: (_, v) => {
      toast.success(v.undo ? 'Check-in undone' : 'Checked in')
      void queryClient.invalidateQueries({ queryKey: ['registrations'] })
    },
    onError: (error) => toast.error(problem(error, 'Could not check in')),
  })

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">Check-in</h1>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormField label="Event" name="event" type="select" value={eventId} options={(events.data ?? []).map((e) => ({ value: e.id, label: e.title }))} onChange={(v) => setEventId(String(v))} />
        <FormField label="Reference code or phone" name="q" value={term} hint="At least 3 characters." onChange={(v) => setTerm(String(v))} />
      </div>

      {eventId !== '' && (
        <p className="text-ink-muted" aria-live="polite">
          Arrived: <strong>{arrived.data ?? '...'}</strong> of <strong>{confirmed.data ?? '...'}</strong> confirmed registrations
        </p>
      )}

      {q.length >= 3 && results.isSuccess && results.data.length === 0 && <p className="card p-4">No registration found for "{q}" at this event.</p>}

      <ul className="space-y-3">
        {(results.data ?? []).map((r) => (
          <li key={r.id} className="card flex flex-wrap items-center justify-between gap-3 p-4">
            <div>
              <p className="text-lg font-semibold">
                {r.name} <span className="text-base font-normal text-ink-muted">{r.reference_code}</span>
              </p>
              <p className="text-ink-muted">
                {r.phone} - {r.quantity} x {r.ticket_type?.name} ({bdt(r.ticket_type?.price)})
              </p>
              <p>
                Status: <strong>{r.status}</strong>
                {r.status === 'pending' && ' (payment not confirmed yet)'}
                {r.checked_in_at && ` - arrived ${new Date(r.checked_in_at).toLocaleTimeString()}`}
              </p>
            </div>
            <div className="flex gap-2">
              {r.status === 'cancelled' || r.status === 'waiting' ? (
                <span className="text-danger">{r.status === 'waiting' ? 'On the waiting list' : 'Cancelled'}</span>
              ) : r.checked_in_at ? (
                <IconButton showText variant="secondary" icon="x" label="Undo" disabled={arrive.isPending} onClick={() => arrive.mutate({ id: r.id, undo: true })} />
              ) : (
                <IconButton showText variant="primary" icon="check" label={r.status === 'pending' ? 'Confirm and check in' : 'Check in'} disabled={arrive.isPending} onClick={() => arrive.mutate({ id: r.id, confirm: r.status === 'pending' })} />
              )}
            </div>
          </li>
        ))}
      </ul>
    </section>
  )
}
