import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../api'
import { CrudForm, CrudPage, type Row } from '../components/CrudPage'
import { modules } from '../modules'
import { eventChildren } from '../eventsConfig'

const eventConfig = modules.find((m) => m.key === 'events')!

/** One event on one page: its details, then its ticket types, speakers and sessions. */
export function EventEditor() {
  const { id } = useParams()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const isNew = id === 'new'

  const event = useQuery({
    queryKey: ['event', id],
    enabled: !isNew,
    queryFn: async () => ((await api.request('GET', `/v1/events/${id}`)) as { data: Row }).data,
  })

  const done = (saved?: Row) => {
    void queryClient.invalidateQueries({ queryKey: ['crud', eventConfig.endpoint] })
    void queryClient.invalidateQueries({ queryKey: ['event', id] })

    if (isNew && saved) navigate(`/events/${saved.id}`, { replace: true })
  }

  if (!isNew && event.isError) {
    return (
      <p role="alert" className="text-danger">
        Could not load the event.
      </p>
    )
  }

  const row = event.data

  return (
    <section className="space-y-8">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p className="text-sm">
            <Link to="/events" className="text-primary-700 hover:underline">
              Events
            </Link>
          </p>
          <h1 className="text-2xl font-semibold">{isNew ? 'New event' : String(row?.title ?? '...')}</h1>
        </div>
        {row && (
          <Link to={`/registrations?event_id=${row.id}`} className="btn btn-secondary">
            Registrations ({String(row.seats_taken ?? 0)} / {String(row.capacity)} seats)
          </Link>
        )}
      </header>

      {(isNew || row) && (
        <div className="card p-4 sm:p-6">
          <h2 className="mb-3 text-xl font-semibold">Details</h2>
          <CrudForm key={`${id}-${String(row?.updated_at)}`} config={eventConfig} row={isNew ? null : (row ?? null)} onDone={done} onCancel={() => navigate('/events')} />
        </div>
      )}

      {row ? (
        <>
          {eventChildren(Number(row.id)).map((config) => (
            <CrudPage key={config.key} config={config} />
          ))}
        </>
      ) : (
        !isNew && <p className="text-ink-muted">Loading...</p>
      )}
      {isNew && <p className="text-ink-muted">Save the event first, then add ticket types, speakers and sessions.</p>}
    </section>
  )
}
