import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { Icon } from '../components/Icon'

/** Dashboard card order: key => [label, admin path, icon]. The API only returns counts the user may see. */
const CARDS: Record<string, [string, string, string]> = {
  unread_messages: ['Unread messages', '/messages', 'mail'],
  events: ['Events', '/events', 'calendar'],
  registrations: ['Registrations', '/registrations', 'users'],
  enquiries: ['Enquiries', '/enquiries', 'mail'],
  services: ['Services', '/services', 'briefcase'],
  testimonials: ['Testimonials', '/testimonials', 'message-square'],
  team: ['Team members', '/team', 'users'],
  gallery: ['Gallery items', '/gallery', 'image'],
}

interface EventsSummary {
  upcoming_events: number
  seats_booked: number
  seats_capacity: number
  pending: number
  waiting: number
  checked_in: number
  next_event: { id: number; title: string; starts_at: string; seats_left: number } | null
}

export function Dashboard() {
  const name = useAuth((s) => s.user?.name)
  const counts = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => ((await api.request('GET', '/v1/dashboard')) as { data: Record<string, number> & { events_summary?: EventsSummary } }).data,
  })

  return (
    <section className="space-y-6">
      <header className="rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-4 sm:p-6 text-white shadow-lg">
        <h1 className="text-2xl font-bold">Dashboard</h1>
        <p className="mt-1 text-white/85">Welcome back, {name}. Here is what is happening on your site.</p>
      </header>

      {counts.isError && (
        <p role="alert" className="text-danger">
          Could not load the counts.
        </p>
      )}

      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        {Object.entries(CARDS)
          .filter(([key]) => counts.data && typeof counts.data[key] === 'number')
          .map(([key, [label, path, icon]]) => (
            <Link key={key} to={path} className="card group p-4 transition hover:-translate-y-0.5 hover:border-primary-400 hover:shadow-md">
              <span className="flex size-10 items-center justify-center rounded-lg bg-primary-100 text-primary-600 transition group-hover:bg-primary-600 group-hover:text-white">
                <Icon name={icon} className="size-5" />
              </span>
              <p className="mt-3 text-3xl font-bold" data-testid={`count-${key}`}>
                {counts.data?.[key]}
              </p>
              <p className="text-ink-muted">{label}</p>
            </Link>
          ))}
      </div>

      {counts.data?.events_summary && <EventsSummaryPanel summary={counts.data.events_summary} />}
    </section>
  )
}

/** Upcoming events at a glance: seats against capacity, what needs action, and the next event. */
function EventsSummaryPanel({ summary }: { summary: EventsSummary }) {
  const stats: [string, string, number | string][] = [
    ['Upcoming events', 'upcoming_events', summary.upcoming_events],
    ['Seats booked', 'seats_booked', `${summary.seats_booked} / ${summary.seats_capacity}`],
    ['Waiting for payment', 'pending', summary.pending],
    ['On the waiting list', 'waiting', summary.waiting],
    ['Checked in', 'checked_in', summary.checked_in],
  ]
  const next = summary.next_event

  return (
    <section aria-labelledby="events-summary" className="card space-y-4 p-4 sm:p-6">
      <h2 id="events-summary" className="text-xl font-bold">
        Events summary
      </h2>
      <dl className="grid grid-cols-2 gap-4 md:grid-cols-5">
        {stats.map(([label, key, value]) => (
          <div key={key}>
            <dt className="text-ink-muted">{label}</dt>
            <dd className="text-2xl font-bold" data-testid={`summary-${key}`}>
              {value}
            </dd>
          </div>
        ))}
      </dl>
      {next ? (
        <p>
          Next event: <Link to={`/events/${next.id}`} className="font-semibold text-primary-700 hover:underline">{next.title}</Link>, {new Date(next.starts_at).toLocaleString()} ({next.seats_left} seats left)
        </p>
      ) : (
        <p className="text-ink-muted">No upcoming events.</p>
      )}
    </section>
  )
}
