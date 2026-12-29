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
    path: 'students/class-details',
    name: 'class-details',
    component: () => import('./pages/ClassDetailsPage.vue'),
    meta: { title: 'Class details', permission: 'students.edit', navName: 'students' },
  },
  {
    path: 'students/:id(\\d+)/edit',
    name: 'student-edit',
    component: () => import('./pages/StudentFormPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Edit student', permission: 'students.edit', navName: 'students' },
  },
  {
    path: 'students/:id(\\d+)/certificates/new',
    name: 'certificate-new',
    component: () => import('./pages/CertificatePage.vue'),
    props: (route) => ({ studentId: Number(route.params.id) }),
    meta: { title: 'New certificate', permission: 'students.certificate.create', navName: 'students' },
  },
  {
    path: 'certificates/:certificateId(\\d+)',
    name: 'certificate',
    component: () => import('./pages/CertificatePage.vue'),
    props: (route) => ({ certificateId: Number(route.params.certificateId) }),
    meta: { title: 'Certificate', permission: 'students.certificate.get', navName: 'students' },
  },
  {
    path: 'students/:id(\\d+)/interview',
    name: 'student-interview',
    component: () => import('./pages/ParentInterviewPage.vue'),
    props: (route) => ({ studentId: Number(route.params.id) }),
    meta: { title: 'Parent interview', permission: 'students.interview.get', navName: 'students' },
  },
  {
    path: 'students/:id(\\d+)/id-card',
    name: 'student-id-card',
    component: () => import('./pages/StudentIdCardPage.vue'),
    props: (route) => ({ studentId: Number(route.params.id) }),
    meta: { title: 'ID card', permission: 'students.card', navName: 'students' },
  },
  { path: 'promotions', name: 'promotions', component: () => import('./pages/PromotionsPage.vue'), meta: { title: 'Promotions', permission: ['student-migrations.index', 'student-migrations.get'] } },
  { path: 'seats', name: 'seats', component: () => import('./pages/SeatsPage.vue'), meta: { title: 'Seats', permission: 'seatsreport' } },
]
