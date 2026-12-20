import type { RouteRecordRaw } from 'vue-router'
import { DEVELOPER } from '@/lib/permissions'

export const academicRoutes: RouteRecordRaw[] = [
  {
    path: 'classes',
    name: 'classes',
    component: () => import('./pages/ClassesPage.vue'),
    meta: { title: 'Classes and sections', permission: ['manage-classes.index', 'manage-sections.index'] },
  },
  {
    path: 'subjects',
    name: 'subjects',
    component: () => import('./pages/SubjectsPage.vue'),
    meta: { title: 'Subjects', permission: 'manage-subjects.index' },
  },
  {
    path: 'exam-grades',
    name: 'grades',
    component: () => import('./pages/GradesPage.vue'),
    meta: { title: 'Exam grades', permission: 'exam-grades.index' },
  },
  {
    path: 'academic-sessions',
    name: 'academic-sessions',
    component: () => import('./pages/AcademicSessionsPage.vue'),
    meta: { title: 'Academic sessions', permission: DEVELOPER },
  },
]
