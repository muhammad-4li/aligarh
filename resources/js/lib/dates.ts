import dayjs, { type Dayjs } from 'dayjs'
import customParseFormat from 'dayjs/plugin/customParseFormat'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(customParseFormat)
dayjs.extend(relativeTime)

export { dayjs }

/** The API always sends dates as YYYY-MM-DD. */
export const API_DATE = 'YYYY-MM-DD'
/** How dates are shown to people: 20 Oct 2025. */
export const DISPLAY_DATE = 'D MMM YYYY'

export function parseApiDate(value: string | null | undefined): Dayjs | null {
  if (!value) return null
  const date = dayjs(value, API_DATE, true)
  return date.isValid() ? date : null
}

export function formatDate(value: string | Date | Dayjs | null | undefined, format = DISPLAY_DATE): string {
  if (!value) return ''
  const date = typeof value === 'string' ? parseApiDate(value) : dayjs(value)
  return date?.isValid() ? date.format(format) : ''
}

export function toApiDate(value: Date | Dayjs | string | null | undefined): string | null {
  if (!value) return null
  const date = dayjs(value)
  return date.isValid() ? date.format(API_DATE) : null
}
