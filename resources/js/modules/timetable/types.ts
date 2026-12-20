export interface IdName {
  id: number
  name: string
}

export const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as const
export type Day = (typeof DAYS)[number]

export interface Period {
  id: number
  day: Day
  /** 24-hour HH:MM; null for an old entry whose time cannot be read. */
  from_time: string | null
  to_time: string | null
  subject: IdName
  teacher: IdName | null
  /** With a teacher's week. */
  class?: IdName
  section?: IdName
}

export interface Timetable {
  class: IdName
  subjects: Array<IdName & { teacher: IdName | null }>
  sections: Array<IdName & { periods: Period[] }>
}

export interface TeacherTimetable {
  teacher: IdName
  periods: Period[]
}

export interface PeriodInput {
  class_id: number
  section_id: number
  subject_id: number
  teacher_id: number | null
  day: Day
  from_time: string
  to_time: string
}
