export type Ratings = Record<string, number>

export interface ReviewPoint {
  key: string
  label: string
}

export interface ReviewStudent {
  id: number
  name: string
  gr_no: string | null
  photo_url: string | null
  /** null when the student is not rated for the month. */
  ratings: Ratings | null
  comment: string | null
}

export interface StudentReviews {
  /** YYYY-MM */
  month: string
  points: ReviewPoint[]
  students: ReviewStudent[]
}

export interface ReviewsQuery {
  month: string
  class_id: number
  section_id?: number
}

export interface StudentReviewInput {
  student_id: number
  ratings: Ratings | null
  comment: string | null
}

export type Band = 'excellent' | 'good' | 'satisfactory' | 'needs_support'
export type SubjectStatus = 'strong' | 'steady' | 'needs_work' | 'absent'

export interface IdName {
  id: number
  name: string
}

/** The days a report covers, YYYY-MM-DD. */
export interface ReportPeriod {
  session: string
  from: string
  to: string
}

export interface PerformanceRules {
  student_weights: Record<'exams' | 'quizzes' | 'attendance' | 'reviews', number>
  subject_weights: Record<'exams' | 'quizzes', number>
  bands: Record<'excellent' | 'good' | 'satisfactory', number>
  subjects: Record<'strong' | 'weak' | 'below_class' | 'drop', number>
  attendance: Record<'good' | 'low', number>
  pass_mark: number
}
export type PerformanceRulesInput = Omit<PerformanceRules, 'pass_mark'>

export interface ReportHead {
  period: ReportPeriod
  rules: PerformanceRules
}

/** Optional limits of a report. */
export interface ReportQuery {
  from?: string
  to?: string
  section_id?: number
  class_id?: number
}

export interface AttendanceTotals {
  present: number
  absent: number
  leave: number
  days: number
  percent: number | null
}
export type MonthAttendance = AttendanceTotals & { month: string }

/** Percentages, except `reviews`, which is the average rating from 1 to 5. null: no data. */
export type PerformanceParts = Record<'exams' | 'quizzes' | 'attendance' | 'reviews', number | null>

export interface SubjectMark {
  exam_id: number
  obtained: number
  total: number
  absent: boolean
  percent: number | null
  grade: string | null
}

export interface SubjectPerformance {
  id: number
  name: string
  exams: number | null
  quizzes: number | null
  score: number | null
  change: number | null
  marks: SubjectMark[]
  class_average: number | null
  status: SubjectStatus
  reasons: Array<'low' | 'below_class' | 'drop'>
}

export interface ExamPerformance {
  id: number
  name: string
  date: string
  obtained: number
  total: number
  percent: number | null
  grade: string | null
  absent: boolean
  class_average: number | null
}

export interface RatingAverage {
  key: string
  label: string
  average: number
}

export interface Remark {
  key: string
  text: string
}
export interface Remarks {
  strengths: Remark[]
  concerns: Remark[]
  suggestions: Remark[]
}

export interface StudentPerformance {
  student: { id: number; name: string; gr_no: string | null; father_name: string | null; photo_url: string | null; class: IdName; section: IdName | null }
  listed: boolean
  score: number | null
  band: Band | null
  parts: PerformanceParts
  subjects: SubjectPerformance[]
  exams: ExamPerformance[]
  quizzes: { taken: number; missed: number }
  attendance: (AttendanceTotals & { months: MonthAttendance[] }) | null
  reviews: { average: number; months: number; points: RatingAverage[]; comment: { month: string; text: string } | null } | null
  remarks: Remarks
}

export type StudentReport = ReportHead & { student: StudentPerformance }
export type ClassStudentsReport = ReportHead & { class: IdName; students: StudentPerformance[] }

/** A student in a list. */
export interface StudentLine {
  id: number
  name: string
  gr_no: string | null
  photo_url: string | null
  /** Class and section. */
  class: string
  score: number | null
  band: Band | null
}

export interface ClassReportSubject {
  id: number
  name: string
  class_average: number | null
  average: number | null
  strong: number
  needs_work: number
}

export type ClassReport = ReportHead & {
  class: IdName
  students: Array<StudentLine & { parts: PerformanceParts; subjects: Array<{ id: number; score: number | null; status: SubjectStatus }> }>
  subjects: ClassReportSubject[]
  exams: Array<{ id: number; name: string; date: string; average: number | null }>
  bands: Array<{ key: Band; label: string; count: number }>
  average: number | null
  attendance: number | null
}

export interface SubjectReportExam {
  id: number
  name: string
  date: string
  sat: number
  absent: number
  average: number | null
  highest: number | null
  lowest: number | null
  passed: number
  pass_rate: number | null
  grades: Array<{ grade: string | null; count: number }>
}

export type SubjectReport = ReportHead & {
  class: IdName
  subject: IdName
  average: number | null
  quiz_average: number | null
  exams: SubjectReportExam[]
  students: Array<StudentLine & { subject: SubjectPerformance }>
}

export type AttentionReport = ReportHead & {
  looked_at: number
  students: Array<StudentLine & { attendance: number | null; level: 'urgent' | 'watch'; reasons: Remark[]; suggestion: string | null }>
}

export type AttendanceAnalysis = ReportHead & {
  total: AttendanceTotals
  classes: Array<IdName & AttendanceTotals>
  months: MonthAttendance[]
  /** 1 is Monday. */
  weekdays: Array<AttendanceTotals & { weekday: number }>
  low_count: number
  low: Array<{ id: number; name: string; gr_no: string | null; class: string } & AttendanceTotals>
}
