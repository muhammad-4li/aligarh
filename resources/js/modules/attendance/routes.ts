import type { RouteRecordRaw } from 'vue-router'
import { attendanceKinds, type AttendanceKind } from './kinds'

const pages: RouteRecordRaw[] = (Object.keys(attendanceKinds) as AttendanceKind[]).map((kind) => ({
  path: `attendance/${kind}`,
  name: attendanceKinds[kind].route,
  component: () => import('./pages/AttendancePage.vue'),
  props: { kind },
  meta: { title: attendanceKinds[kind].title, permission: `${attendanceKinds[kind].permission}.index` },
}))

export const attendanceRoutes: RouteRecordRaw[] = [
  ...pages,
  {
    path: 'attendance/leave',
    name: 'attendance-leave',
    component: () => import('./pages/LeavePage.vue'),
    meta: { title: 'Leave', permission: 'attendance-leave.index' },
  },
]
