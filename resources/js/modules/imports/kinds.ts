import type { ImportType } from './types'

export interface ImportKind {
  /** Page title, e.g. "Import students". */
  title: string
  description: string
  one: string
  many: string
  /** The list these records show on: its route name and label. */
  list: { name: string; label: string }
  path: string
  permission: string
  /** What undoing takes away, in words. */
  undo: string
}

/** What can be added from an Excel file. Each needs the permission of its one-by-one form. */
export const importKinds: Record<ImportType, ImportKind> = {
  students: {
    title: 'Import students',
    description: 'Admit many students, with their guardians, from an Excel file.',
    one: 'student', many: 'students',
    list: { name: 'students', label: 'Students' }, path: 'students/import', permission: 'students.add',
    undo: 'The students and the guardians it added are removed. This works only while none of them has an invoice, attendance, marks, a login or a change.',
  },
}
