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
  teachers: {
    title: 'Import teachers',
    description: 'Add many teachers at once, from an Excel file or typed here.',
    one: 'teacher', many: 'teachers',
    list: { name: 'teachers', label: 'Teachers' }, path: 'teachers/import', permission: 'teacher.add',
    undo: 'The teachers it added are removed. This works only while none of them is in use or changed.',
  },
  employees: {
    title: 'Import employees',
    description: 'Add many employees at once, from an Excel file or typed here.',
    one: 'employee', many: 'employees',
    list: { name: 'employees', label: 'Employees' }, path: 'employees/import', permission: 'employee.add',
    undo: 'The employees it added are removed. This works only while none of them is in use or changed.',
  },
  books: {
    title: 'Import books',
    description: 'Add many library books at once, from an Excel file or typed here.',
    one: 'book', many: 'books',
    list: { name: 'library', label: 'Library' }, path: 'library/import', permission: 'library.add',
    undo: 'The books it added are removed. This works only while none of them is in use or changed.',
  },
  items: {
    title: 'Import stock items',
    description: 'Add many stock items at once, from an Excel file or typed here.',
    one: 'item', many: 'items',
    list: { name: 'items', label: 'Items' }, path: 'items/import', permission: 'items.add',
    undo: 'The items it added are removed. This works only while none of them is in use or changed.',
  },
  expenses: {
    title: 'Add many expenses',
    description: 'Type or paste many expenses at once, or take them from an Excel file.',
    one: 'expense', many: 'expenses',
    list: { name: 'expenses', label: 'Expenses' }, path: 'expenses/import', permission: 'expense.add',
    undo: 'The expenses it added are removed. This works only while none of them is in use or changed.',
  },
}
