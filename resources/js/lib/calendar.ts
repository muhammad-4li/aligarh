import { parseDate, type CalendarDate } from '@internationalized/date'
import { parseApiDate } from './dates'

/** YYYY-MM-DD to the date object Reka UI's calendars use. Undefined for anything that is not a real date. */
export function toCalendarDate(value: string | null | undefined): CalendarDate | undefined {
  return value && parseApiDate(value) ? parseDate(value) : undefined
}
