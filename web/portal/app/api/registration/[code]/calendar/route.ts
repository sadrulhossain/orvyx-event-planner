const apiBase = () => (process.env.API_INTERNAL_URL ?? 'http://api.localhost/api').replace(/\/+$/, '')

/** The event as an .ics file for a registration, relayed from the API. */
export async function GET(_request: Request, { params }: { params: Promise<{ code: string }> }) {
  const { code } = await params
  if (!/^EV-[A-Z2-9]{8}$/.test(code)) return new Response('Not found', { status: 404 })

  try {
    const response = await fetch(`${apiBase()}/v1/public/registrations/${code}/event.ics`, { cache: 'no-store' })
    if (!response.ok) return new Response('Not found', { status: response.status === 429 ? 429 : 404 })

    return new Response(await response.text(), {
      headers: { 'Content-Type': 'text/calendar; charset=utf-8', 'Content-Disposition': `attachment; filename="${code}.ics"`, 'Cache-Control': 'private, no-store' },
    })
  } catch {
    return new Response('Unavailable', { status: 502 })
  }
}
