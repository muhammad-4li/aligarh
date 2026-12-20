import type { RouteRecordRaw } from 'vue-router'

export const communicationRoutes: RouteRecordRaw[] = [
  { path: 'notices', name: 'notices', component: () => import('./pages/NoticesPage.vue'), meta: { title: 'Notice board', permission: 'noticeboard.index' } },
]
