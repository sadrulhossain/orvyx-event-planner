import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { ApiError } from '@gd/api-client'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { DataTable } from '../components/DataTable'
import { FormField } from '../components/FormField'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { downloadFile } from '../lib/download'
import { bdt, when, type Registration } from '../eventsConfig'
import type { Listing } from '../types'

const STATUSES = [
  { value: 'pending', label: 'Pending' },
  { value: 'confirmed', label: 'Confirmed' },
  { value: 'cancelled', label: 'Cancelled' },
  { value: 'waiting', label: 'Waiting list' },
]

/** Why a status change was refused (for example no seats left to restore a cancelled registration). */
export function problem(error: unknown, fallback: string): string {
  if (error instanceof ApiError && error.details) return Object.values(error.details)[0]?.[0] ?? fallback

  return fallback
}

/** Event options for a filter dropdown. */
export function useEventOptions() {
  return useQuery({
    queryKey: ['options', '/v1/events'],
    staleTime: 60_000,
    queryFn: async () => ((await api.request('GET', '/v1/events')) as { data: { id: number; title: string }[] }).data.map((e) => ({ value: e.id, label: e.title })),
  })
}

export function RegistrationsPage() {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const [params, setParams] = useSearchParams()
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const eventId = params.get('event_id') ?? ''
  const status = params.get('status') ?? ''
  const events = useEventOptions()

  const filters = { event_id: eventId || undefined, status: status || undefined, q: search.trim() || undefined }
  const list = useQuery({
    queryKey: ['registrations', page, filters],
    placeholderData: keepPreviousData,
    queryFn: async () => (await api.request('GET', '/v1/registrations', { query: { page, ...filters } })) as Listing<Registration>,
  })

  const change = useMutation({
    mutationFn: ({ id, status }: { id: number; status: Registration['status'] }) => api.request('PATCH', `/v1/registrations/${id}`, { body: { status } }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['registrations'] })
      void queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
    onError: (error) => toast.error(problem(error, 'Could not change the registration')),
  })

  const setFilter = (name: string, value: unknown) => {
    const next = new URLSearchParams(params)
    if (value) next.set(name, String(value))
    else next.delete(name)
    setParams(next)
    setPage(1)
  }

  const exportCsv = async () => {
    try {
      await downloadFile('/v1/registrations/export', filters, 'registrations.csv')
    } catch {
      toast.error('Could not export the registrations')
    }
  }

  const canUpdate = can('registrations.update')
  const meta = list.data?.meta

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">Registrations</h1>
        {can('registrations.export') && <IconButton showText variant="secondary" icon="save" label="Export CSV" onClick={() => void exportCsv()} />}
      </header>

      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Event" name="event_id" type="select" value={eventId} options={events.data ?? []} onChange={(v) => setFilter('event_id', v)} />
        <FormField label="Status" name="status" type="select" value={status} options={STATUSES} onChange={(v) => setFilter('status', v)} />
        <FormField
          label="Search"
          name="q"
          value={search}
          hint="Name, phone, email or reference code."
          onChange={(v) => {
            setSearch(String(v))
            setPage(1)
          }}
        />
      </div>

      {list.isError ? (
        <p role="alert" className="text-danger">
          Could not load the registrations.
        </p>
      ) : (
        <DataTable
          columns={[
            { key: 'reference_code', header: 'Reference' },
            { key: 'name', header: 'Name', render: (r: Registration) => (<span>{r.name}<br /><span className="text-sm text-ink-muted">{r.phone}</span></span>) },
            { key: 'event', header: 'Event', render: (r: Registration) => r.event?.title ?? '' },
            { key: 'ticket', header: 'Ticket', render: (r: Registration) => `${r.quantity} x ${r.ticket_type?.name ?? ''} (${bdt(r.ticket_type?.price)})` },
            { key: 'status', header: 'Status' },
            { key: 'checked_in_at', header: 'Checked in', render: (r: Registration) => (r.checked_in_at ? when(r.checked_in_at) : '') },
          ]}
          rows={list.data?.data ?? []}
          rowKey={(r) => r.id}
          loading={list.isPending}
          empty="No registrations match."
          actions={
            canUpdate
              ? (r) => (
                  <span className="inline-flex gap-2">
                    {r.status !== 'confirmed' && <IconButton variant="row" icon="check" label="Confirm" disabled={change.isPending} onClick={() => change.mutate({ id: r.id, status: 'confirmed' })} />}
                    {r.status !== 'cancelled' && <IconButton variant="row-danger" icon="x" label="Cancel registration" disabled={change.isPending} onClick={() => change.mutate({ id: r.id, status: 'cancelled' })} />}
                  </span>
                )
              : undefined
          }
        />
      )}

      {meta && meta.last_page > 1 && (
        <nav className="flex items-center justify-end gap-3" aria-label="Pagination">
          <IconButton variant="secondary" icon="chevron-left" label="Previous" disabled={page <= 1} onClick={() => setPage(page - 1)} />
          <span className="text-ink-muted">
            {meta.current_page} / {meta.last_page}
          </span>
          <IconButton variant="secondary" icon="chevron-right" label="Next" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)} />
        </nav>
      )}
    </section>
  )
}
