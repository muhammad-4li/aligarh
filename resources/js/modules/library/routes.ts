import type { RouteRecordRaw } from 'vue-router'

export const libraryRoutes: RouteRecordRaw[] = [
  { path: 'library', name: 'library', component: () => import('./pages/BooksPage.vue'), meta: { title: 'Library', permission: 'library.index' } },
]
