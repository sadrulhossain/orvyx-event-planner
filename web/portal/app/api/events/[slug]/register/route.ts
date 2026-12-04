const apiBase = () => (process.env.API_INTERNAL_URL ?? 'http://api.localhost/api').replace(/\/+$/, '')

/** Browser registration form -> API (same relay as /api/contact): status and body, 422 field errors included, come back unchanged. */
export async function POST(request: Request, { params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params
  const forwardedFor = request.headers.get('x-forwarded-for')

  try {
    const response = await fetch(`${apiBase()}/v1/public/events/${encodeURIComponent(slug)}/registrations`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(forwardedFor ? { 'X-Forwarded-For': forwardedFor } : {}) },
      body: await request.text(),
      cache: 'no-store',
    })

    return new Response(await response.text(), { status: response.status, headers: { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' } })
  } catch {
    return Response.json({ error: { code: 'unavailable', message: 'The service is unavailable.' } }, { status: 502 })
  }
}
