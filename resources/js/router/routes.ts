import type { RouteRecordRaw } from 'vue-router'
import { academicRoutes } from '@/modules/academics/routes'
import { dashboardRoutes } from '@/modules/dashboard/routes'
import { enquiryRoutes } from '@/modules/enquiries/routes'
import { guardianRoutes } from '@/modules/guardians/routes'
import { staffRoutes } from '@/modules/staff/routes'
import { attendanceRoutes } from '@/modules/attendance/routes'
import { timetableRoutes } from '@/modules/timetable/routes'
import { examRoutes } from '@/modules/exams/routes'
import { performanceRoutes } from '@/modules/performance/routes'
import { feeRoutes } from '@/modules/fees/routes'
import { importRoutes } from '@/modules/imports/routes'
import { financeRoutes } from '@/modules/finance/routes'
import { libraryRoutes } from '@/modules/library/routes'
import { communicationRoutes } from '@/modules/communication/routes'
import { adminRoutes } from '@/modules/admin/routes'
import { studentRoutes } from '@/modules/students/routes'

declare module 'vue-router' {
  interface RouteMeta {
    /** Page title, shown as "Title · School". */
    title?: string
    /** Only for signed-out users (sign-in, forgotten password). */
    guest?: boolean
    /** Open to everyone (error pages). */
    public?: boolean
    /** Permission (legacy route name), or any of several. */
    permission?: string | string[]
    /** Menu item to highlight on a page that is not in the menu itself (a student's profile → Students). */
    navName?: string
  }
}

/**
 * Module routes are added here part by part in Phase 6, each from its own
 * modules/<name>/routes.ts, so every page is loaded only when opened.
 */
export const routes: RouteRecordRaw[] = [
  {
    // Not '/': this layout would then also match the home page and show it empty.
    path: '/auth',
    redirect: { name: 'login' },
    component: () => import('@/layouts/AuthLayout.vue'),
    children: [
      { path: '/login', name: 'login', component: () => import('@/pages/auth/LoginPage.vue'), meta: { guest: true, title: 'Sign in' } },
      { path: '/forgot-password', name: 'forgot-password', component: () => import('@/pages/auth/ForgotPasswordPage.vue'), meta: { guest: true, title: 'Forgotten password' } },
      { path: '/reset-password/:token', name: 'reset-password', component: () => import('@/pages/auth/ResetPasswordPage.vue'), meta: { guest: true, title: 'Set a new password' } },
    ],
  },
  {
    path: '/',
    component: () => import('@/layouts/AppLayout.vue'),
    children: [
      ...dashboardRoutes,
      ...studentRoutes,
      ...guardianRoutes,
      ...enquiryRoutes,
      ...academicRoutes,
      ...staffRoutes,
      ...attendanceRoutes,
      ...timetableRoutes,
      ...examRoutes,
      ...performanceRoutes,
      ...feeRoutes,
      ...importRoutes,
      ...financeRoutes,
      ...libraryRoutes,
      ...communicationRoutes,
      ...adminRoutes,
      { path: 'account', name: 'account', component: () => import('@/pages/account/AccountPage.vue'), meta: { title: 'My account' } },
      { path: 'forbidden', name: 'forbidden', component: () => import('@/pages/errors/ForbiddenPage.vue'), meta: { title: 'No access' } },
      { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('@/pages/errors/NotFoundPage.vue'), meta: { title: 'Page not found' } },
    ],
  },
]
