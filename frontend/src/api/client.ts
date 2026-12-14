import { API_BASE_URL } from '../config'

const TOKEN_KEY = 'kv_token'

export function getToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token: string | null): void {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    // storage blocked (private mode): the session just lasts until reload
  }
}

/** Error with the fields of the API error JSON: {"error": {"code", "message", "details"}}. */
export class ApiError extends Error {
  readonly status: number
  readonly code: string
  readonly details: Record<string, unknown>

  constructor(status: number, code: string, message: string, details: Record<string, unknown> = {}) {
    super(message)
    this.status = status
    this.code = code
    this.details = details
  }

  /** Field errors from a 422 response, e.g. { email: "Please enter a valid email." } */
  get fieldErrors(): Record<string, string> {
    return (this.details.fields as Record<string, string>) ?? {}
  }
}

/** Fired when the server says our token is no longer valid. AuthProvider listens and signs out. */
export const AUTH_EXPIRED_EVENT = 'kv:auth-expired'

export async function apiFetch<T>(path: string, options: { method?: string; body?: unknown; signal?: AbortSignal } = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (options.body !== undefined) headers['Content-Type'] = 'application/json'
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`

  let response: Response
  try {
    response = await fetch(API_BASE_URL + path, {
      method: options.method ?? 'GET',
      headers,
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
      signal: options.signal,
    })
  } catch (e) {
    if (e instanceof DOMException && e.name === 'AbortError') throw e
    throw new ApiError(0, 'network_error', 'Cannot reach the server. Please check your connection.')
  }

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    const err = data?.error ?? {}
    if (response.status === 401 && err.code === 'invalid_token') {
      window.dispatchEvent(new Event(AUTH_EXPIRED_EVENT))
    }
    throw new ApiError(response.status, err.code ?? 'http_error', err.message ?? 'Something went wrong.', err.details ?? {})
  }

  return data as T
}

/** Media paths from the API ("/media/covers/x.svg") live on the API server. */
export function assetUrl(path: string): string {
  return path.startsWith('/') ? API_BASE_URL + path : path
}
