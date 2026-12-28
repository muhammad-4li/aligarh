import { displayFormats, formatTime } from '@/lib/dates'
import { DAYS, type Day, type Period } from './types'

/** "08:00" → "8:00"; the end time carries AM/PM: "8:00 to 8:40 AM". 24-hour schools read "08:00 to 08:40". */
export function periodRange(from: string | null, to: string | null, separator = ' to '): string {
  if (displayFormats.time === 'HH:mm') return `${formatTime(from) || '?'}${separator}${formatTime(to) || '?'}`
  const sameHalf = from && to && Number(from.slice(0, 2)) < 12 === Number(to.slice(0, 2)) < 12
  return `${clock(from, !sameHalf)}${separator}${clock(to, true)}`
}

function clock(time: string | null, withHalf: boolean): string {
  if (!time) return '?'
  const [h, m] = time.split(':').map(Number) as [number, number]
  const text = `${h % 12 || 12}:${String(m).padStart(2, '0')}`
  return withHalf ? `${text} ${h < 12 ? 'AM' : 'PM'}` : text
}

const minutes = (time: string | null) => (time && /^\d{1,2}:\d{2}/.test(time) ? Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5)) : null)
const byTime = (a: Period, b: Period) => (a.from_time ?? '99').localeCompare(b.from_time ?? '99') || (a.to_time ?? '').localeCompare(b.to_time ?? '')

export interface MatrixCell {
  period: Period
  /** Shown in the cell when this day's time differs from the column's usual time (e.g. a short Friday). */
  ownTime: boolean
  /** Overlaps another period on the same day (two things at once). */
  clash: boolean
}
export interface MatrixColumn {
  number: number
  /** The usual time of this period across the week. */
  from: string | null
  to: string | null
  /** A break after this period on most days. */
  breakAfter: { from: string | null; to: string | null } | null
}
export interface Matrix {
  days: Day[]
  columns: MatrixColumn[]
  rows: Record<Day, Array<MatrixCell | null>>
  clashes: number
}

function mode<T>(values: T[], key: (value: T) => string): T | undefined {
  const counts = new Map<string, { value: T; count: number }>()
  for (const value of values) {
    const k = key(value)
    const entry = counts.get(k) ?? { value, count: 0 }
    entry.count++
    counts.set(k, entry)
  }
  return [...counts.values()].sort((a, b) => b.count - a.count)[0]?.value
}

/**
 * A week as a grid: days down the side, the 1st, 2nd, 3rd... period of each day across the top,
 * with the time most days have for that period, and a break column where most days have a gap.
 * Monday to Saturday always; Sunday only when it has periods.
 */
export function buildMatrix(periods: Period[]): Matrix {
  const days = DAYS.filter((day) => day !== 'Sunday' || periods.some((period) => period.day === 'Sunday'))
  const sorted = Object.fromEntries(days.map((day) => [day, periods.filter((period) => period.day === day).sort(byTime)])) as Record<Day, Period[]>
  const count = Math.max(0, ...days.map((day) => sorted[day].length))

  const columns: MatrixColumn[] = Array.from({ length: count }, (_, index) => {
    const at = days.map((day) => sorted[day][index]).filter((period): period is Period => !!period)
    const usual = mode(at, (period) => `${period.from_time}-${period.to_time}`)
    const gaps = days
      .map((day) => ({ end: sorted[day][index]?.to_time ?? null, next: sorted[day][index + 1]?.from_time ?? null }))
      .filter((gap) => gap.end && gap.next && (minutes(gap.next)! - minutes(gap.end)!) >= 10)
    const withNext = days.filter((day) => sorted[day][index + 1]).length
    const common = gaps.length > 0 && gaps.length * 2 >= withNext ? mode(gaps, (gap) => `${gap.end}-${gap.next}`)! : null
    return { number: index + 1, from: usual?.from_time ?? null, to: usual?.to_time ?? null, breakAfter: common ? { from: common.end, to: common.next } : null }
  })

  let clashes = 0
  const rows = Object.fromEntries(
    days.map((day) => {
      const list = sorted[day]
      const cells = columns.map((column, index) => {
        const period = list[index]
        if (!period) return null
        const before = list[index - 1]
        const after = list[index + 1]
        const overlaps = (other?: Period) => !!other && minutes(other.from_time)! < minutes(period.to_time)! && minutes(period.from_time)! < minutes(other.to_time)!
        const clash = overlaps(before) || overlaps(after)
        if (clash) clashes++
        return { period, ownTime: period.from_time !== column.from || period.to_time !== column.to, clash }
      })
      return [day, cells]
    }),
  ) as Record<Day, Array<MatrixCell | null>>

  return { days, columns, rows, clashes }
}

export interface SubjectLoad {
  subject: string
  teachers: string[]
  periods: number
}

/** Each subject with its teachers and periods a week, for the key under a printed timetable. */
export function subjectLoads(periods: Period[], label: (period: Period) => string = (period) => period.subject.name): SubjectLoad[] {
  const map = new Map<string, SubjectLoad>()
  for (const period of periods) {
    const key = label(period)
    const entry = map.get(key) ?? { subject: key, teachers: [], periods: 0 }
    entry.periods++
    const teacher = period.teacher?.name
    if (teacher && !entry.teachers.includes(teacher)) entry.teachers.push(teacher)
    map.set(key, entry)
  }
  return [...map.values()].sort((a, b) => b.periods - a.periods || a.subject.localeCompare(b.subject))
}

export const ordinal = (n: number) => `${n}${['th', 'st', 'nd', 'rd'][(n % 100 >= 11 && n % 100 <= 13) || n % 10 > 3 ? 0 : n % 10]}`
