/** Teachers and employees use the same screens; this says what differs. */
export type StaffKind = 'teacher' | 'employee'

export interface StaffKindConfig {
  kind: StaffKind
  /** API path and route names. */
  path: 'teachers' | 'employees'
  one: string
  many: string
  /** Legacy permission prefix: teacher.index, employee.add … */
  permission: 'teacher' | 'employee'
  /** The job line under the name: subject for teachers, role for employees. */
  jobLabel: string
}

export const staffKinds: Record<StaffKind, StaffKindConfig> = {
  teacher: { kind: 'teacher', path: 'teachers', one: 'teacher', many: 'Teachers', permission: 'teacher', jobLabel: 'Subject' },
  employee: { kind: 'employee', path: 'employees', one: 'employee', many: 'Employees', permission: 'employee', jobLabel: 'Job' },
}
