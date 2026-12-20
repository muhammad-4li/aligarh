import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios'
import { toApiError } from './errors'

/**
 * The one HTTP client. Same-origin session auth: axios sends the session cookie and copies the
 * XSRF-TOKEN cookie into the X-XSRF-TOKEN header by itself. Every failure becomes an ApiError.
 */
export const http = axios.create({
  baseURL: '/spa-api/v1',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

type RetriableConfig = InternalAxiosRequestConfig & { _retried419?: boolean }

let onUnauthenticated: () => void = () => {}

/** Called by the auth store, so a 401 anywhere sends the user to the sign-in page. */
export function setUnauthenticatedHandler(handler: () => void): void {
  onUnauthenticated = handler
}

http.interceptors.response.use(undefined, async (error: AxiosError) => {
  const config = error.config as RetriableConfig | undefined
  const status = error.response?.status

  // Expired CSRF token: any GET gives a fresh XSRF-TOKEN cookie; then retry once.
  if (status === 419 && config && !config._retried419) {
    config._retried419 = true
    await axios.get('/app', { withCredentials: true }).catch(() => undefined)
    return http.request(config)
  }

  if (status === 401 && !config?.url?.startsWith('/auth/')) {
    onUnauthenticated()
  }

  return Promise.reject(toApiError(error))
})

/** Turn ListParams into the query string Laravel expects (filter[class_id]=1,2). */
export function listQuery(params: Record<string, unknown>): Record<string, string | number> {
  const query: Record<string, string | number> = {}

  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === '') continue

    if (key === 'filter' && typeof value === 'object') {
      for (const [field, filterValue] of Object.entries(value as Record<string, unknown>)) {
        if (filterValue === undefined || filterValue === null || filterValue === '') continue
        const joined = Array.isArray(filterValue) ? filterValue.join(',') : String(filterValue)
        if (joined !== '') query[`filter[${field}]`] = joined
      }
      continue
    }

    query[key] = typeof value === 'number' ? value : String(value)
  }

  return query
}
