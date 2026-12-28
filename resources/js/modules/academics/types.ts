export interface IdName {
  id: number
  name: string
}

export interface SectionDetail {
  id: number
  class_id: number
  name: string
  nick_name: string
  /** 0 when no limit is set. */
  capacity: number
  teacher: IdName | null
  studying: number
}

export interface SchoolClass {
  id: number
  name: string
  numeric_name: number | null
  gr_prefix: string
  teacher: IdName | null
  studying: number
  subjects: number
  sections: SectionDetail[]
}

export interface MarkPart {
  name: string
  marks: number
}

export interface Subject {
  id: number
  class_id: number
  name: string
  book: string
  teacher: IdName | null
  examinable: boolean
  mark_parts: MarkPart[]
  /** Lists only, from the timetable. */
  periods_per_week?: number
  sections?: Array<{ section: IdName; teacher: IdName | null; periods: number }>
}

export interface AcademicSessionRow {
  id: number
  title: string
  start: string | null
  end: string | null
}

export interface GradeRow {
  id?: number
  from_percent: number
  to_percent: number
  grade: string
  name: string
}
