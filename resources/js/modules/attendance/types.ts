import type { PersonType } from './kinds'

export type Mark = 'present' | 'absent' | 'leave'

export interface LeaveRef {
  id: number
  from_date: string
  to_date: string
  remarks: string | null
}

export interface AttendancePerson {
  id: number
  name: string
  /** GR number, subject or job. */
  detail: string | null
  photo_url: string | null
  status: Mark | null
  leave: LeaveRef | null
}

export interface AttendanceSheet {
  date: string
  people: AttendancePerson[]
}

export interface SheetQuery {
  date: string
  class_id?: number
  section_id?: number
}

export interface ReportRow {
  id: number
  name: string
  detail: string | null
  /** Day of the month → mark; unmarked days are left out. */
  marks: Record<string, Mark>
  present: number
  absent: number
  leave: number
}

export interface AttendanceReport {
  month: string
  days: Array<{ day: number; date: string; weekend: boolean }>
  people: ReportRow[]
}

export interface PersonOption {
  id: number
  name: string
  detail: string | null
}

export interface Leave {
  id: number
  type: PersonType
  person: PersonOption
  from_date: string
  to_date: string
  days: number
  remarks: string | null
}

export interface LeaveInput {
  type: PersonType
  person_id: number
  from_date: string
  to_date: string
  remarks: string
}
