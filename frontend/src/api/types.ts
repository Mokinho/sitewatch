export type Status = 'up' | 'down' | 'unknown'

export interface User {
  id: number
  name: string
  email: string
}

export interface Site {
  id: number
  name: string
  url: string
  check_interval_minutes: number
  is_active: boolean
  status: Status
  last_http_status: number | null
  last_response_ms: number | null
  last_checked_at: string | null
  uptime_24h: number | null
  avg_response_ms_24h?: number | null
  ssl: { expires_at: string | null; days_left: number | null; expiring_soon: boolean }
  created_at: string | null
}

export interface Check {
  status: 'up' | 'down'
  http_status: number | null
  response_ms: number | null
  error: string | null
  checked_at: string
}

export interface Incident {
  id: number
  reason: string
  started_at: string
  resolved_at: string | null
  duration_minutes: number
  ongoing: boolean
}

export interface DnsRecord {
  type: string
  value: string
  ttl: number | null
}

export interface Summary {
  sites: number
  up: number
  down: number
  paused: number
  uptime_24h: number | null
  avg_response_ms_24h: number | null
  ssl_expiring_soon: number
}

export interface SiteInput {
  name: string
  url: string
  check_interval_minutes: number
  is_active?: boolean
}

export interface Meta {
  intervals: number[]
  default_interval: number
  max_sites: number
}

export interface RegisterInput {
  name: string
  email: string
  password: string
  password_confirmation: string
}

export interface AuthResult {
  token: string
  user: User
}

/** Everything the dashboard needs from a backend — real API or in-browser demo. */
export interface Api {
  readonly isDemo: boolean
  meta(): Promise<Meta>
  register(input: RegisterInput): Promise<{ message: string; email: string }>
  resendVerification(email: string): Promise<{ message: string }>
  login(email: string, password: string): Promise<AuthResult>
  logout(): Promise<void>
  me(): Promise<User>
  summary(): Promise<Summary>
  sites(): Promise<Site[]>
  site(id: number): Promise<Site>
  createSite(input: SiteInput): Promise<Site>
  updateSite(id: number, input: Partial<SiteInput>): Promise<Site>
  deleteSite(id: number): Promise<void>
  checkNow(id: number): Promise<Site>
  checks(id: number, hours?: number): Promise<Check[]>
  incidents(id: number): Promise<Incident[]>
  dns(id: number): Promise<{ host: string; records: DnsRecord[] }>
}

/** Field errors returned by Laravel validation (HTTP 422). */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errors: Record<string, string[]> = {},
    public data: Record<string, unknown> = {},
  ) {
    super(message)
  }
}
