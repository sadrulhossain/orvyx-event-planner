import { ApiError, createClient } from '@gd/api-client'
import { defaultLocale } from './i18n'

/**
 * Server-side API access with classic Next caching: every public read is cached for REVALIDATE seconds and tagged with
 * the table name the API's webhook sends (/api/revalidate), so an edit in the admin refreshes just that content.
 */
export const REVALIDATE = 3600
export const EVENTS_REVALIDATE = 60

/** "/v1/public/team" -> "team_members", the tag ContentObserver sends (the model's table name). */
const TAGS: Record<string, string[]> = {
  settings: ['settings'],
  sections: ['sections'],
  services: ['services'],
  testimonials: ['testimonials'],
  team: ['team_members'],
  gallery: ['gallery_items'],
  // An event page is built from several tables: a change to any of them refreshes it.
  events: ['events', 'event_types', 'speakers', 'event_sessions', 'ticket_types', 'gallery_items'],
  'event-types': ['event_types'],
}

export function tagFor(url: string): string[] {
  const resource = new URL(url).pathname.split('/public/')[1]?.split('/')[0]
  return (resource ? TAGS[resource] : undefined) ?? []
}

const baseUrl = () => process.env.API_INTERNAL_URL ?? 'http://api.localhost/api'

/** One client per locale: `?lang=` makes the API return a single language per field (the second falls back to the first). */
export function apiFor(locale: string) {
  return createClient({
    baseUrl: baseUrl(),
    lang: locale === defaultLocale ? undefined : locale,
    fetch: (input, init) => {
      const url = String(input)
      // Registrations are private and seat counts move with every sale: events refresh within a minute, a confirmation never caches.
      if (url.includes('/public/registrations/')) return fetch(input, { ...init, cache: 'no-store' })

      return fetch(input, { ...init, next: { revalidate: url.includes('/public/events') ? EVENTS_REVALIDATE : REVALIDATE, tags: tagFor(url) } })
    },
  })
}

export interface Media {
  url: string
  webp: Record<string, string>
}

export interface EventType {
  id: number
  name: string
  slug: string
}

export interface TicketType {
  id: number
  name: string
  description: string | null
  price: string
  seats_left: number | null
  on_sale: boolean
}

export interface EventSession {
  id: number
  speaker_id: number | null
  title: string
  description: string | null
  starts_at: string
  ends_at: string
  room: string | null
}

export interface Speaker {
  id: number
  name: string
  role: string | null
  bio: string | null
  image: Media | null
}

export interface PortalEvent {
  id: number
  type: EventType | null
  title: string
  slug: string
  summary: string | null
  starts_at: string
  ends_at: string
  venue_name: string | null
  venue_address: string | null
  venue_map_url: string | null
  image: Media | null
  status: 'published' | 'closed'
  registration_open: boolean
  seats_left: number | null
  description?: string | null
  sessions?: EventSession[]
  speakers?: Speaker[]
  gallery?: GalleryItem[]
  ticket_types?: TicketType[]
}

export interface RegistrationSummary {
  reference_code: string
  status: 'pending' | 'confirmed' | 'cancelled' | 'waiting'
  name: string
  quantity: number
  event: { title: string; slug: string; starts_at: string }
  ticket_type: { name: string; price: string }
}

export interface Settings {
  site_name: string
  tagline: string | null
  logo?: Media | null
  currency?: string | null
  currency_symbol?: string | null
  favicon?: Media | null
  address: string | null
  phone: string | null
  email: string | null
  hours: Record<string, { open: string | null; close: string | null; closed: boolean }> | null
  social_links: Record<string, string | null>
}

export interface Section {
  id: number
  key: string
  title: string
  content: string | null
  image: Media | null
  sort_order: number
  is_visible: boolean
}

export interface Service {
  id: number
  title: string
  description: string | null
  image: Media | null
}

export interface Testimonial {
  id: number
  author_name: string
  author_role: string | null
  quote: string
  image: Media | null
}

export interface TeamMember {
  id: number
  name: string
  role: string
  bio: string | null
  image: Media | null
}

export interface GalleryItem {
  id: number
  title: string | null
  caption: string | null
  image: Media | null
}

type Listing<T> = { data: T[] }

export async function getSettings(locale: string): Promise<Settings> {
  return ((await apiFor(locale).request('GET', '/v1/public/settings')) as { data: Settings }).data
}

/** Visible sections in display order. The API already filters; `is_visible` is checked again so a stale cache cannot show a hidden one. */
export async function getSections(locale: string): Promise<Section[]> {
  const rows = ((await apiFor(locale).request('GET', '/v1/public/sections')) as Listing<Section>).data

  return rows.filter((section) => section.is_visible)
}

export async function getList<T>(locale: string, resource: 'services' | 'testimonials' | 'team' | 'gallery' | 'faqs'): Promise<T[]> {
  return ((await apiFor(locale).request('GET', `/v1/public/${resource}`)) as Listing<T>).data
}

export async function getEvents(locale: string, query: { type?: string; when?: 'past'; month?: string; per_page?: number } = {}): Promise<PortalEvent[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/events', { query: { per_page: 50, ...query } })) as Listing<PortalEvent>).data
}

/** One event with its schedule, speakers, tickets and photos; null when the slug is unknown or the event is not public. */
export async function getEvent(locale: string, slug: string): Promise<PortalEvent | null> {
  try {
    return ((await apiFor(locale).request('GET', '/v1/public/events/{slug}', { path: { slug } })) as { data: PortalEvent }).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null
    throw error
  }
}

export async function getEventTypes(locale: string): Promise<EventType[]> {
  return ((await apiFor(locale).request('GET', '/v1/public/event-types')) as Listing<EventType>).data
}

export async function getRegistration(locale: string, code: string): Promise<RegistrationSummary | null> {
  try {
    return ((await apiFor(locale).request('GET', '/v1/public/registrations/{code}', { path: { code } })) as { data: RegistrationSummary }).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null
    throw error
  }
}

/** One visible service; null when it is hidden or gone (the API answers 404). */
export async function getService(locale: string, id: string): Promise<Service | null> {
  try {
    return ((await apiFor(locale).request('GET', `/v1/public/services/${encodeURIComponent(id)}`)) as { data: Service }).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null
    throw error
  }
}
