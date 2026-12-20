import type { RouteRecordRaw } from 'vue-router'

export const examRoutes: RouteRecordRaw[] = [
  {
    path: 'exams',
    name: 'exams',
    component: () => import('./pages/ExamsPage.vue'),
    meta: { title: 'Exams', permission: 'exam.index' },
  },
]
