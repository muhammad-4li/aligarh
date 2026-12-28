export interface IdName {
  id: number
  name: string
}

export interface Exam {
  id: number
  name: string
  /** One exam of each kind per session, e.g. "Assessment Test", "Exam". */
  kind: IdName
  description: string | null
  start_date: string
  end_date: string
  /** Only active exams take marks and show in reports. */
  active: boolean
  has_results: boolean
}

export interface ExamInput {
  kind_id: number
  name: string
  description: string | null
  start_date: string
  end_date: string
  active: boolean
}

export interface MarkPart {
  name: string
  marks: number
}

export interface ClassMarks {
  exam: IdName
  class: IdName
  students: number
  subjects: Array<IdName & { parts: MarkPart[]; total_marks: number; entered: number }>
}

/** Every subject's marks of a class. `cells` is keyed "<subject id>:<part name>": a number, "A" for absent, or empty. */
export interface ClassMarksGrid {
  exam: IdName
  class: IdName
  subjects: Array<IdName & { parts: MarkPart[]; total_marks: number }>
  students: Array<{ id: number; name: string; gr_no: string | null; section: string | null; cells: Record<string, string> }>
}

export interface PartMark {
  /** null when not entered yet. */
  marks: number | null
  present: boolean
}

export interface SubjectMarks {
  exam: IdName
  subject: IdName & { class_id: number }
  parts: MarkPart[]
  total_marks: number
  saved: boolean
  students: Array<{ id: number; name: string; gr_no: string | null; marks: PartMark[] | null; total: number | null }>
}

export interface ExamRemarks {
  total_marks: number
  students: Array<{ id: number; name: string; gr_no: string | null; obtained: number; percentage: number | null; remarks: string | null }>
}

export interface Quiz {
  id: string
  title: string
  date: string
  class: IdName | null
  /** null: the whole class. */
  section: IdName | null
  /** null for quizzes saved before subjects were asked for. */
  subject: IdName | null
  teacher: IdName | null
  total_marks: number
  /** Students with a saved mark, absent included. */
  marked: number
}

export interface QuizInput {
  title: string
  date: string
  class_id: number
  section_id: number | null
  subject_id: number | null
  teacher_id: number | null
  total_marks: number
}

export interface QuizResults {
  quiz: Quiz
  students: Array<{ id: number; name: string; gr_no: string | null; present: boolean | null; marks: number | null }>
}
