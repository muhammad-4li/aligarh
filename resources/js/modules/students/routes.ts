import type { RouteRecordRaw } from 'vue-router'

export const studentRoutes: RouteRecordRaw[] = [
  {
    path: 'students',
    name: 'students',
    component: () => import('./pages/StudentListPage.vue'),
    meta: { title: 'Students', permission: 'students.index' },
  },
  {
    path: 'students/:id(\\d+)',
    name: 'student',
    component: () => import('./pages/StudentProfilePage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Student', permission: 'students.profile', navName: 'students' },
  },
]
