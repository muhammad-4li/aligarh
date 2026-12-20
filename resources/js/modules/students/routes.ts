import type { RouteRecordRaw } from 'vue-router'

export const studentRoutes: RouteRecordRaw[] = [
  {
    path: 'students',
    name: 'students',
    component: () => import('./pages/StudentListPage.vue'),
    meta: { title: 'Students', permission: 'students.index' },
  },
]
