const apiBase = () => (process.env.API_INTERNAL_URL ?? 'http://api.localhost/api').replace(/\/+$/, '')

/** The ticket QR (SVG) of a registration, relayed from the API. The reference code is the secret, so nothing is cached. */
export async function GET(_request: Request, { params }: { params: Promise<{ code: string }> }) {
  const { code } = await params
  if (!/^EV-[A-Z2-9]{8}$/.test(code)) return new Response('Not found', { status: 404 })

  try {
    const response = await fetch(`${apiBase()}/v1/public/registrations/${code}/ticket.svg`, { cache: 'no-store' })
    if (!response.ok) return new Response('Not found', { status: response.status === 429 ? 429 : 404 })

    return new Response(await response.text(), { headers: { 'Content-Type': 'image/svg+xml', 'Cache-Control': 'private, no-store', 'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'" } })
  } catch {
    return new Response('Unavailable', { status: 502 })
  }
}
