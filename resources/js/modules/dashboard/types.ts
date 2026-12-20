export interface AttendanceDay {
  total: number
  marked: number
  present: number
  absent: number
}

export interface DashboardData {
  date: string
  months: string[]
  counts: {
    students: number
    student_capacity: number | null
    teachers: number
    employees: number
    guardians: number
    classes: number
    users: number
    books: number
    items: number
    vendors: number
    vouchers: number
  } | null
  attendance_today: { students: AttendanceDay; teachers: AttendanceDay; employees: AttendanceDay } | null
  attendance_trend: { students: Array<number | null>; teachers: Array<number | null>; employees: Array<number | null> } | null
  fees: {
    collected: string[]
    billed: string[]
    collected_today: string
    collected_in_session: string
    outstanding: string
  } | null
  expenses: { by_type: Array<{ type: string; amounts: string[]; total: string }>; total: string } | null
  notices: Array<{ id: number; title: string; notice: string | null; till_date: string }> | null
}
