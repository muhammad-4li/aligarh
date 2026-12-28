import type { RouteRecordRaw } from 'vue-router'

export const performanceRoutes: RouteRecordRaw[] = [
  {
    path: 'student-reviews',
    name: 'student-reviews',
    component: () => import('./pages/StudentReviewsPage.vue'),
    meta: { title: 'Student reviews', permission: 'student-reviews.make' },
  },
]
