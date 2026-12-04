import { getValidToken } from '../auth/oauth'
import { config } from './config'

/** Downloads an authenticated file (the browser cannot send the bearer token on a plain link). */
export async function downloadFile(path: string, query: Record<string, string | undefined>, filename: string): Promise<void> {
  const search = new URLSearchParams(Object.entries(query).filter((e): e is [string, string] => Boolean(e[1])))
  const token = await getValidToken()
  const response = await fetch(`${config.apiBase()}${path}${search.size ? `?${search}` : ''}`, {
    headers: { Accept: 'text/csv', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
  })
  if (!response.ok) throw new Error(`Download failed (${response.status})`)

  const url = URL.createObjectURL(await response.blob())
  const link = Object.assign(document.createElement('a'), { href: url, download: filename })
  document.body.append(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(url)
}
