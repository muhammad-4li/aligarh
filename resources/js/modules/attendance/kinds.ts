/** Students, teachers and employees use the same attendance screens; this says what differs. */
export type AttendanceKind = 'students' | 'teachers' | 'employees'
export type PersonType = 'student' | 'teacher' | 'employee'

export interface AttendanceKindConfig {
  kind: AttendanceKind
  /** Route name of the page. */
  route: `attendance-${AttendanceKind}`
  title: string
  /** One person: "student". */
  one: PersonType
  /** Legacy permission prefix: student-attendance.make … */
  permission: 'student-attendance' | 'teacher-attendance' | 'employee-attendance'
  /** Students are taken class by class, and not on Saturday or Sunday. */
  byClass: boolean
}

export const attendanceKinds: Record<AttendanceKind, AttendanceKindConfig> = {
  students: { kind: 'students', route: 'attendance-students', title: 'Student attendance', one: 'student', permission: 'student-attendance', byClass: true },
  teachers: { kind: 'teachers', route: 'attendance-teachers', title: 'Teacher attendance', one: 'teacher', permission: 'teacher-attendance', byClass: false },
  employees: { kind: 'employees', route: 'attendance-employees', title: 'Employee attendance', one: 'employee', permission: 'employee-attendance', byClass: false },
}

export const personTypes: Array<{ value: PersonType; label: string; plural: string }> = [
  { value: 'student', label: 'Student', plural: 'Students' },
  { value: 'teacher', label: 'Teacher', plural: 'Teachers' },
  { value: 'employee', label: 'Employee', plural: 'Employees' },
]
