import { ApiError, type Api, type AuthResult, type Check, type DnsRecord, type Incident, type Site, type SiteInput, type Summary, type User } from './types'

const TOKEN_KEY = 'sitewatch.token'

export const tokenStore = {
  get: (): string | null => {
    try {
      return localStorage.getItem(TOKEN_KEY)
    } catch {
      return null
    }
  },
  set: (token: string | null) => {
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token)
      else localStorage.removeItem(TOKEN_KEY)
    } catch {
      /* storage unavailable: token lives for this page only */
    }
  },
}

/** Talks to the Laravel API with a Sanctum bearer token. */
export function createHttpApi(baseUrl: string): Api {
  async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
    const token = tokenStore.get()
    const res = await fetch(`${baseUrl}${path}`, {
      ...init,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...init.headers,
      },
    })

    if (res.status === 204) return undefined as T

    const body = await res.json().catch(() => ({}))
    if (!res.ok) {
      if (res.status === 401) tokenStore.set(null)
      throw new ApiError(body.message ?? `Request failed (${res.status})`, res.status, body.errors)
    }
    return body as T
  }

  const send = (method: string, data?: unknown): RequestInit => ({
    method,
    body: data === undefined ? undefined : JSON.stringify(data),
  })

  return {
    isDemo: false,
    login: (email, password) => request<AuthResult>('/login', send('POST', { email, password })),
    logout: async () => {
      await request('/logout', send('POST'))
    },
    me: async () => (await request<{ user: User }>('/me')).user,
    summary: () => request<Summary>('/summary'),
    sites: async () => (await request<{ data: Site[] }>('/sites')).data,
    site: async (id) => (await request<{ data: Site }>(`/sites/${id}`)).data,
    createSite: async (input: SiteInput) => (await request<{ data: Site }>('/sites', send('POST', input))).data,
    updateSite: async (id, input) => (await request<{ data: Site }>(`/sites/${id}`, send('PATCH', input))).data,
    deleteSite: (id) => request<void>(`/sites/${id}`, send('DELETE')),
    checkNow: async (id) => (await request<{ data: Site }>(`/sites/${id}/check`, send('POST'))).data,
    checks: async (id, hours = 24) => (await request<{ data: Check[] }>(`/sites/${id}/checks?hours=${hours}`)).data,
    incidents: async (id) => (await request<{ data: Incident[] }>(`/sites/${id}/incidents`)).data,
    dns: (id) => request<{ host: string; records: DnsRecord[] }>(`/sites/${id}/dns`),
  }
}
