export type ImportType = 'students' | 'teachers' | 'employees' | 'books' | 'items' | 'expenses'

export interface ImportColumn {
  key: string
  label: string
  required: boolean
  kind: 'text' | 'date' | 'number' | 'phone' | 'email' | 'id_card' | 'choice'
  hint: string | null
  options: string[]
}

export interface ImportRun {
  id: number
  file_name: string | null
  rows: number
  by: string | null
  at: string | null
  undone_at: string | null
}

export interface ImportSetup {
  columns: ImportColumn[]
  most_rows: number
  recent: ImportRun[]
}

/** `id` is the row's number in the file. */
export interface ImportRow {
  id: number
  cells: Record<string, string>
}

export interface ImportQuestion {
  key: string
  text: string
  options: Array<{ value: string; label: string }>
  answer: string | null
}

export interface ImportCheck {
  rows: ImportRow[]
  /** "<row>|<column>" => what is wrong. */
  problems: Record<string, string>
  blocker: string | null
  summary: string[]
  notes: string[]
  questions: ImportQuestion[]
  ready: boolean
}

export interface ImportRowsInput {
  rows: ImportRow[]
  answers: Record<string, string>
  file_name: string | null
}
