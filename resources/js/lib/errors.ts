import { isAxiosError } from 'axios'

export type FieldErrors = Record<string, string>

/**
 * One error shape for the whole app, made from any failed request.
 * `fields` holds the first message per field from a 422 response, ready for form fields.
 */
export class ApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly fields: FieldErrors = {},
  ) {
    super(message)
    this.name = 'ApiError'
  }

  get isValidation(): boolean {
    return this.status === 422
  }
}

const FALLBACK: Record<number, string> = {
  0: 'Could not reach the server. Check your internet connection and try again.',
  401: 'Please sign in again.',
  403: 'You do not have permission to do this.',
  404: 'We could not find what you were looking for.',
  419: 'The page expired. Please try again.',
  422: 'Some fields need attention.',
  429: 'Too many tries. Please wait a minute and try again.',
  500: 'Something went wrong on the server. Please try again.',
}

export function toApiError(error: unknown): ApiError {
  if (error instanceof ApiError) {
    return error
  }

  if (isAxiosError(error)) {
    const status = error.response?.status ?? 0
    const body = (error.response?.data ?? {}) as { message?: unknown; errors?: Record<string, unknown> }

    const fields: FieldErrors = {}
    for (const [field, messages] of Object.entries(body.errors ?? {})) {
      const first = Array.isArray(messages) ? messages[0] : messages
      if (typeof first === 'string') {
        fields[field] = first
      }
    }

    const serverMessage = typeof body.message === 'string' && body.message.trim() !== '' ? body.message : null
    // Server-side 500 messages can be technical; show our own words for those.
    const message = status >= 500 ? FALLBACK[500]! : (serverMessage ?? FALLBACK[status] ?? FALLBACK[500]!)

    return new ApiError(message, status, fields)
  }

  return new ApiError(error instanceof Error ? error.message : FALLBACK[500]!, 0)
}
