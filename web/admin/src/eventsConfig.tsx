import type { CrudConfig, Row } from './components/CrudPage'

export const when = (value: unknown) => (value ? new Date(String(value)).toLocaleString() : '')

/** A registration as the admin API returns it (`RegistrationResource`). */
export interface Registration {
  id: number
  reference_code: string
  event_id: number
  event?: { id: number; title: string; starts_at: string }
  ticket_type_id: number
  ticket_type?: { id: number; name: string; price: string }
  name: string
  phone: string
  email: string
  quantity: number
  status: 'pending' | 'confirmed' | 'cancelled' | 'waiting'
  checked_in_at: string | null
  created_at: string
}

/** The seven-field BDT price: "1500.00" -> "BDT 1,500". */
export const bdt = (price: unknown) => {
  const n = Number(price)

  return n > 0 ? `BDT ${n.toLocaleString('en-US', { maximumFractionDigits: 2 })}` : 'Free'
}

const seats = (r: Row) => `${String(r.seats_taken ?? 0)} / ${String(r.capacity)}`

/** Event types and events: list screens. An event is edited on its own page (EventEditor), not in a dialog. */
export const eventModules: CrudConfig[] = [
  {
    key: 'events',
    path: '/events',
    title: 'Events',
    noun: 'Event',
    endpoint: '/v1/events',
    image: true,
    newPath: '/events/new',
    editPath: (r) => `/events/${r.id}`,
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'title', header: 'Title' },
      { key: 'type', header: 'Type', render: (r) => String((r.type as { name?: string } | undefined)?.name ?? '') },
      { key: 'starts_at', header: 'Starts', render: (r) => when(r.starts_at) },
      { key: 'status', header: 'Status' },
      { key: 'seats', header: 'Seats taken', render: seats },
    ],
    fields: [
      { name: 'event_type_id', label: 'Type', type: 'select', required: true, optionsFrom: { endpoint: '/v1/event-types', map: (t: { id: number; name: string }) => ({ value: t.id, label: t.name }) } },
      { name: 'title', label: 'Title', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes. Used in the event address.' },
      { name: 'status', label: 'Status', type: 'select', initial: 'draft', hint: 'Draft is hidden. Closed is shown but takes no registrations.', options: [{ value: 'draft', label: 'Draft' }, { value: 'published', label: 'Published' }, { value: 'closed', label: 'Closed' }] },
      { name: 'starts_at', label: 'Starts', type: 'datetime', required: true },
      { name: 'ends_at', label: 'Ends', type: 'datetime', required: true },
      { name: 'capacity', label: 'Capacity', type: 'number', required: true, hint: 'Total seats across all ticket types.' },
      { name: 'venue_name', label: 'Venue', bilingual: true },
      { name: 'venue_address', label: 'Address', bilingual: true },
      { name: 'venue_map_url', label: 'Map link', hint: 'A link to the venue on a map (https).' },
      { name: 'summary', label: 'Summary', type: 'textarea', bilingual: true },
      { name: 'description', label: 'Description', type: 'richtext', bilingual: true },
    ],
  },
  {
    // Enquiries come from the public form; the planner reads them and sets the status.
    key: 'enquiries',
    path: '/enquiries',
    title: 'Enquiries',
    noun: 'Enquiry',
    endpoint: '/v1/enquiries',
    canCreate: false,
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'created_at', header: 'Received', render: (r) => when(r.created_at) },
      { key: 'name', header: 'From', render: (r) => `${String(r.name)} (${String(r.phone)})` },
      { key: 'type', header: 'Type', render: (r) => String((r.type as { name?: string } | null)?.name ?? '') },
      { key: 'event_date', header: 'Date' },
      { key: 'guests', header: 'Guests' },
      { key: 'budget', header: 'Budget', render: (r) => (r.budget ? bdt(r.budget) : '') },
      { key: 'message', header: 'Message', render: (r) => <span className="whitespace-pre-line">{String(r.message)}</span> },
      { key: 'status', header: 'Status' },
    ],
    fields: [{ name: 'status', label: 'Status', type: 'select', required: true, options: [{ value: 'new', label: 'New' }, { value: 'contacted', label: 'Contacted' }, { value: 'closed', label: 'Closed' }] }],
  },
  {
    key: 'event_types',
    path: '/event-types',
    title: 'Event types',
    noun: 'Event type',
    endpoint: '/v1/event-types',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'slug', header: 'Slug' },
      { key: 'sort_order', header: 'Order' },
    ],
    fields: [
      { name: 'name', label: 'Name', bilingual: true, required: true },
      { name: 'slug', label: 'Slug', required: true, hint: 'Lowercase letters, numbers and dashes.' },
      { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
    ],
  },
]

/** The three lists shown on one event's page, each scoped to the event. */
export function eventChildren(eventId: number): CrudConfig[] {
  const scope = { name: 'event_id', value: eventId }

  return [
    {
      key: 'ticket_types',
      path: '/ticket-types',
      title: 'Ticket types',
      noun: 'Ticket type',
      endpoint: '/v1/ticket-types',
      scope,
      embedded: true,
      rowLabel: (r) => String(r.name),
      columns: [
        { key: 'name', header: 'Name' },
        { key: 'price', header: 'Price', render: (r) => bdt(r.price) },
        { key: 'quantity', header: 'Tickets' },
        { key: 'seats_left', header: 'Left now' },
        { key: 'sales', header: 'On sale', render: (r) => (r.sales_start_at || r.sales_end_at ? `${when(r.sales_start_at) || 'now'} to ${when(r.sales_end_at) || 'the event'}` : 'Always') },
      ],
      fields: [
        { name: 'name', label: 'Name', bilingual: true, required: true },
        { name: 'description', label: 'Description', type: 'textarea', bilingual: true },
        { name: 'price', label: 'Price (BDT)', type: 'number', required: true, hint: '0 makes it a free ticket, confirmed at once. Paid tickets wait for you to confirm.' },
        { name: 'quantity', label: 'Tickets available', type: 'number', required: true },
        { name: 'sales_start_at', label: 'Sales start', type: 'datetime', hint: 'Empty: on sale now.' },
        { name: 'sales_end_at', label: 'Sales end', type: 'datetime', hint: 'Empty: until the event ends.' },
        { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
      ],
    },
    {
      key: 'speakers',
      path: '/speakers',
      title: 'Speakers',
      noun: 'Speaker',
      endpoint: '/v1/speakers',
      scope,
      embedded: true,
      image: true,
      rowLabel: (r) => String(r.name),
      columns: [
        { key: 'name', header: 'Name' },
        { key: 'role', header: 'Role' },
        { key: 'sort_order', header: 'Order' },
      ],
      fields: [
        { name: 'name', label: 'Name', bilingual: true, required: true },
        { name: 'role', label: 'Role', bilingual: true },
        { name: 'bio', label: 'Bio', type: 'textarea', bilingual: true },
        { name: 'sort_order', label: 'Order', type: 'number', initial: 0 },
      ],
    },
    {
      key: 'sessions',
      path: '/sessions',
      title: 'Sessions',
      noun: 'Session',
      endpoint: '/v1/sessions',
      scope,
      embedded: true,
      rowLabel: (r) => String(r.title),
      columns: [
        { key: 'starts_at', header: 'Starts', render: (r) => when(r.starts_at) },
        { key: 'title', header: 'Title' },
        { key: 'room', header: 'Room' },
      ],
      fields: [
        { name: 'title', label: 'Title', bilingual: true, required: true },
        { name: 'description', label: 'Description', type: 'textarea', bilingual: true },
        { name: 'speaker_id', label: 'Speaker', type: 'select', optionsFrom: { endpoint: `/v1/speakers?event_id=${eventId}`, map: (s: { id: number; name: string }) => ({ value: s.id, label: s.name }) } },
        { name: 'starts_at', label: 'Starts', type: 'datetime', required: true },
        { name: 'ends_at', label: 'Ends', type: 'datetime', required: true },
        { name: 'room', label: 'Room', bilingual: true },
      ],
    },
  ]
}
