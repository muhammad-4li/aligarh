import type { RouteRecordRaw } from 'vue-router'

export const timetableRoutes: RouteRecordRaw[] = [
  {
    path: 'timetable',
    name: 'timetable',
    component: () => import('./pages/TimetablePage.vue'),
    meta: { title: 'Timetable', permission: 'routines.index' },
  },
]
