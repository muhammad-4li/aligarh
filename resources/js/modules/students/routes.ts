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
  {
    path: 'students/new',
    name: 'student-new',
    component: () => import('./pages/StudentFormPage.vue'),
    meta: { title: 'Admit a student', permission: ['students.add', 'students.create.visitor'], navName: 'students' },
  },
  {
    path: 'students/:id(\\d+)/edit',
    name: 'student-edit',
    component: () => import('./pages/StudentFormPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Edit student', permission: 'students.edit', navName: 'students' },
  },
]
