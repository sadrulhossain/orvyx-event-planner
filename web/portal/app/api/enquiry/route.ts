const apiBase = () => (process.env.API_INTERNAL_URL ?? 'http://api.localhost/api').replace(/\/+$/, '')

/** Browser enquiry form -> API (same relay as /api/contact). */
export async function POST(request: Request) {
  const forwardedFor = request.headers.get('x-forwarded-for')

  try {
    const response = await fetch(`${apiBase()}/v1/enquiries`, {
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
