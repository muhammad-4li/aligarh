import type { BadgeVariants } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import type { Band, PerformanceParts, ReportPeriod, StaffParts, SubjectStatus } from './types'

type Tone = NonNullable<BadgeVariants['tone']>

/** Names, badge tones and ring colours of the bands. The name is always shown, never the colour alone. */
export const bands: Record<Band, { label: string; tone: Tone; text: string }> = {
  excellent: { label: 'Excellent', tone: 'success', text: 'text-success' },
  good: { label: 'Good', tone: 'info', text: 'text-info' },
  satisfactory: { label: 'Satisfactory', tone: 'warning', text: 'text-warning' },
  needs_support: { label: 'Needs support', tone: 'danger', text: 'text-danger' },
}

/** `mark` keeps the meaning in a black-and-white print. */
export const statuses: Record<SubjectStatus, { label: string; tone: Tone; mark: string }> = {
  strong: { label: 'Strong', tone: 'success', mark: '▲' },
  steady: { label: 'Steady', tone: 'neutral', mark: '' },
  needs_work: { label: 'Needs work', tone: 'danger', mark: '▼' },
  absent: { label: 'Absent', tone: 'warning', mark: '' },
}

/** A figure as a whole percentage, or a dash without data. */
export function percent(value: number | null | undefined): string {
  return value === null || value === undefined ? '–' : `${Math.round(value)}%`
}

/** An exam result as the result card prints it, with the school's decimals. */
export function exact(value: number | null | undefined): string {
  return value === null || value === undefined ? '–' : `${value}%`
}

export function signed(value: number): string {
  const rounded = Math.round(value)
  return rounded > 0 ? `+${rounded}` : rounded < 0 ? `−${Math.abs(rounded)}` : '0'
}

export function periodText(period: ReportPeriod): string {
  return `${formatDate(period.from)} to ${formatDate(period.to)}`
}

const PARTS: Array<{ key: keyof PerformanceParts; label: string }> = [
  { key: 'exams', label: 'exams' },
  { key: 'quizzes', label: 'quizzes' },
  { key: 'attendance', label: 'attendance' },
  { key: 'reviews', label: 'teacher ratings' },
]

/** What a teacher's or an employee's score is made of. */
export const staffParts: Array<{ key: keyof StaffParts; label: string }> = [
  { key: 'appraisal', label: 'appraisal' },
  { key: 'attendance', label: 'attendance' },
  { key: 'results', label: 'results' },
  { key: 'records', label: 'records kept' },
]

/** "Score: exams 50%, quizzes 20%, … No data for quizzes, so the rest count for more." */
export function scoreNote(weights: Record<string, number>, parts?: Partial<Record<string, number | null>>, labels: Array<{ key: string; label: string }> = PARTS): string {
  const used = labels.filter(({ key }) => (weights[key] ?? 0) > 0)
  const text = `The score is made up of ${used.map(({ key, label }) => `${label} ${weights[key]}%`).join(', ')}.`
  const missing = parts ? used.filter(({ key }) => parts[key] === null || parts[key] === undefined).map(({ label }) => label) : []
  return missing.length && missing.length < used.length ? `${text} There is no data for ${missing.join(' or ')}, so the rest count for more.` : text
}
