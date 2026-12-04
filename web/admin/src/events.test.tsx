import { describe, expect, it } from 'vitest'
import { blank, payload } from './lib/crud'
import { bdt, eventChildren, eventModules } from './eventsConfig'
import { modules } from './modules'

describe('event modules', () => {
  const events = eventModules.find((m) => m.key === 'events')!

  it('registers events and event types as modules gated by their own permissions', () => {
    expect(modules.map((m) => m.key)).toEqual(expect.arrayContaining(['events', 'event_types']))
    expect(events).toMatchObject({ endpoint: '/v1/events', image: true, newPath: '/events/new' })
    expect(events.editPath?.({ id: 7 })).toBe('/events/7')
  })

  it('has a bilingual rich-text description and datetime fields', () => {
    expect(events.fields.find((f) => f.name === 'description')).toMatchObject({ type: 'richtext', bilingual: true })
    expect(events.fields.filter((f) => f.type === 'datetime').map((f) => f.name)).toEqual(['starts_at', 'ends_at'])
    expect(blank(events.fields)).toMatchObject({ status: 'draft', title: '', title_2nd: '' })
  })

  it('sends blank optional text as null and keeps both languages', () => {
    const body = payload(events.fields, { event_type_id: 1, title: 'T', title_2nd: '', slug: 't', status: 'draft', starts_at: '2027-01-01T10:00:00.000Z', ends_at: '2027-01-01T12:00:00.000Z', capacity: 10, venue_name: '', description: '<p>x</p>' })
    expect(body).toMatchObject({ title_2nd: null, venue_name: null, description: '<p>x</p>', capacity: 10 })
  })
})

describe('eventChildren', () => {
  const children = eventChildren(42)

  it('builds ticket types, speakers and sessions scoped to the event', () => {
    expect(children.map((c) => c.key)).toEqual(['ticket_types', 'speakers', 'sessions'])
    for (const c of children) expect(c).toMatchObject({ scope: { name: 'event_id', value: 42 }, embedded: true })
    expect(children.map((c) => c.endpoint)).toEqual(['/v1/ticket-types', '/v1/speakers', '/v1/sessions'])
  })

  it('offers only the event\'s own speakers on a session', () => {
    const speaker = children[2]!.fields.find((f) => f.name === 'speaker_id')!
    expect(speaker.optionsFrom?.endpoint).toBe('/v1/speakers?event_id=42')
    expect(speaker.optionsFrom?.map({ id: 5, name: 'Karim' } as never)).toEqual({ value: 5, label: 'Karim' })
  })

  it('shows remaining seats per ticket type and a speaker photo panel', () => {
    expect(children[0]!.columns.map((c) => c.key)).toContain('seats_left')
    expect(children[1]!.image).toBe(true)
  })
})

describe('bdt', () => {
  it('formats prices and calls zero free', () => {
    expect(bdt('1500.00')).toBe('BDT 1,500')
    expect(bdt(0)).toBe('Free')
    expect(bdt('0.00')).toBe('Free')
  })
})
