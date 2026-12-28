import dayjs, { type Dayjs } from 'dayjs'
import customParseFormat from 'dayjs/plugin/customParseFormat'
import relativeTime from 'dayjs/plugin/relativeTime'
import { reactive } from 'vue'

dayjs.extend(customParseFormat)
dayjs.extend(relativeTime)

export { dayjs }

/** The API always sends dates as YYYY-MM-DD. */
export const API_DATE = 'YYYY-MM-DD'
/** How dates are shown to people unless the school chose otherwise: 20 Oct 2025. */
export const DISPLAY_DATE = 'D MMM YYYY'
export const DISPLAY_TIME = 'h:mm A'

/** The formats a school can choose in System settings > Display. Keep in step with App\Support\DateFormats. */
export const DATE_FORMATS = ['D MMM YYYY', 'D MMMM YYYY', 'DD/MM/YYYY', 'DD-MM-YYYY', 'DD.MM.YYYY', 'MM/DD/YYYY', 'MMM D, YYYY', 'YYYY-MM-DD'] as const
export const TIME_FORMATS = ['h:mm A', 'HH:mm'] as const

/**
 * The school's chosen formats. Reactive, so anything on screen that shows a date updates when the
 * setting is saved. Set from the signed-in user's school (stores/auth).
 */
export const displayFormats = reactive({ date: DISPLAY_DATE as string, time: DISPLAY_TIME as string })

export function setDisplayFormats(date?: string | null, time?: string | null): void {
  displayFormats.date = date && (DATE_FORMATS as readonly string[]).includes(date) ? date : DISPLAY_DATE
  displayFormats.time = time && (TIME_FORMATS as readonly string[]).includes(time) ? time : DISPLAY_TIME
}

export function parseApiDate(value: string | null | undefined): Dayjs | null {
  if (!value) return null
  const date = dayjs(value, API_DATE, true)
  return date.isValid() ? date : null
}

/** A date as the school shows dates. Pass a format only for a part of a date, e.g. 'MMMM YYYY'. */
export function formatDate(value: string | Date | Dayjs | null | undefined, format?: string): string {
  if (!value) return ''
  const date = typeof value === 'string' ? parseApiDate(value) ?? parseTimestamp(value) : dayjs(value)
  return date?.isValid() ? date.format(format ?? displayFormats.date) : ''
}

/** A moment (e.g. "2025-10-20T09:15:00+05:00") as the school shows a date and time. */
export function formatDateTime(value: string | Date | Dayjs | null | undefined): string {
  if (!value) return ''
  const date = typeof value === 'string' ? parseTimestamp(value) : dayjs(value)
  return date?.isValid() ? date.format(`${displayFormats.date}, ${displayFormats.time}`) : ''
}

/** A time of day: "14:30" or "14:30:00" from the API, or a full moment. */
export function formatTime(value: string | Date | Dayjs | null | undefined): string {
  if (!value) return ''
  if (typeof value === 'string' && /^\d{1,2}:\d{2}(:\d{2})?$/.test(value)) {
    const time = dayjs(value, value.length > 5 ? 'H:mm:ss' : 'H:mm', true)
    return time.isValid() ? time.format(displayFormats.time) : ''
  }
  const date = typeof value === 'string' ? parseTimestamp(value) : dayjs(value)
  return date?.isValid() ? date.format(displayFormats.time) : ''
}

/** Only full ISO moments ("2025-10-20T09:15:00Z", "2025-10-20 09:15:00"); never guess at 01/04/2025. */
function parseTimestamp(value: string): Dayjs | null {
  if (!/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/.test(value)) return null
  const date = dayjs(value)
  return date.isValid() ? date : null
}

export function toApiDate(value: Date | Dayjs | string | null | undefined): string | null {
  if (!value) return null
  const date = dayjs(value)
  return date.isValid() ? date.format(API_DATE) : null
}

/**
 * How people type a date into a date field: the school's format in figures, so "D MMM YYYY" is typed
 * as DD/MM/YYYY and "MMM D, YYYY" (American) as MM/DD/YYYY.
 */
export function entryFormat(display: string = displayFormats.date): string {
  if (/^(DD[/.-]MM[/.-]YYYY|MM\/DD\/YYYY|YYYY-MM-DD)$/.test(display)) return display
  return display.startsWith('MMM') ? 'MM/DD/YYYY' : 'DD/MM/YYYY'
}

/**
 * A typed date to YYYY-MM-DD, or null when it is not a whole, real date. Takes the entry format with
 * or without leading zeros and with any of / - . or space between the parts, the school's display
 * format ("9 Mar 2015"), and YYYY-MM-DD.
 */
export function parseTypedDate(text: string, display: string = displayFormats.date): string | null {
  const value = text.trim().replace(/\s+/g, ' ')
  if (!value) return null
  const entry = entryFormat(display)
  const order = entry.startsWith('YYYY') ? 'ymd' : entry.startsWith('MM') ? 'mdy' : 'dmy'
  const parts = value.split(/[/.\- ]/)
  if (parts.length === 3 && parts.every((part) => /^\d+$/.test(part))) {
    const [a, b, c] = parts as [string, string, string]
    const ymd = /^\d{4}$/.test(a) ? [a, b, c] : order === 'mdy' ? [c, a, b] : [c, b, a]
    const [year, month, day] = ymd as [string, string, string]
    if (!/^\d{4}$/.test(year)) return null
    const iso = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`
    return parseApiDate(iso) ? iso : null
  }
  for (const format of [display, 'D MMM YYYY', 'D MMMM YYYY', 'MMM D, YYYY', 'MMMM D, YYYY']) {
    const date = dayjs(value, format, true)
    if (date.isValid()) return date.format(API_DATE)
  }
  return null
}
