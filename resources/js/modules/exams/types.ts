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
