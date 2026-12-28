import type { RouteRecordRaw } from 'vue-router'

const students = { permission: 'student-performance.index', navName: 'performance' }

export const performanceRoutes: RouteRecordRaw[] = [
  {
    path: 'student-reviews',
    name: 'student-reviews',
    component: () => import('./pages/StudentReviewsPage.vue'),
    meta: { title: 'Student reviews', permission: 'student-reviews.make' },
  },
  {
    path: 'performance',
    name: 'performance',
    component: () => import('./pages/PerformancePage.vue'),
    meta: { title: 'Performance reports', permission: 'student-performance.index' },
  },
  {
    path: 'performance/students/:id(\\d+)',
    name: 'performance-student',
    component: () => import('./pages/StudentPerformancePage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Student performance report', ...students },
  },
  {
    path: 'performance/classes/:id(\\d+)',
    name: 'performance-class',
    component: () => import('./pages/ClassPerformancePage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Class performance', ...students },
  },
  {
    path: 'performance/classes/:id(\\d+)/students',
    name: 'performance-class-students',
    component: () => import('./pages/ClassStudentsPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Student performance reports', ...students },
  },
  {
    path: 'performance/classes/:id(\\d+)/subjects/:subject(\\d+)',
    name: 'performance-subject',
    component: () => import('./pages/SubjectPerformancePage.vue'),
    props: (route) => ({ id: Number(route.params.id), subject: Number(route.params.subject) }),
    meta: { title: 'Subject analysis', ...students },
  },
  {
    path: 'performance/attention',
    name: 'performance-attention',
    component: () => import('./pages/AttentionPage.vue'),
    meta: { title: 'Students who need attention', ...students },
  },
  {
    path: 'performance/attendance',
    name: 'performance-attendance',
    component: () => import('./pages/AttendanceAnalysisPage.vue'),
    meta: { title: 'Attendance analysis', ...students },
  },
]
