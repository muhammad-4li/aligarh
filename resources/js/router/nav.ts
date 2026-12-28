import { DEVELOPER } from '@/lib/permissions'
import {
  ArrowUpRight, Award, BadgePercent, Bell, BookOpen, BriefcaseBusiness, CalendarCheck, CalendarClock,
  CalendarOff, CalendarRange, ChartColumn, ClipboardList, HandCoins, LayoutDashboard, LayoutGrid,
  LibraryBig, ListChecks, Megaphone, MessageSquare, Package, Presentation, ReceiptText, School,
  Settings, ShieldCheck, SlidersHorizontal, Star, Store, UserCheck, UserCog, UserPlus, Users, Wallet,
  GraduationCap, Armchair, History, TrendingUp,
} from '@lucide/vue'
import type { Component } from 'vue'
import type { RouteLocationRaw } from 'vue-router'

export interface NavItem {
  label: string
  icon: Component
  /** Permission (legacy route name) needed to see the item. */
  permission: string | string[]
  /** A page of the new app… */
  to?: RouteLocationRaw
  /** …or, until its module is rebuilt in Phase 6, the old screen. */
  legacy?: string
}

export interface NavGroup {
  label: string
  items: NavItem[]
}

/**
 * The sidebar, grouped as in docs/upgrade/UI_DESIGN.md §4. While a module is not rebuilt yet,
 * its item opens the old screen, so the new app can be used for everything from day one.
 * Phase 6 swaps `legacy` for `to` one module at a time.
 */
export const navigation: NavGroup[] = [
  {
    label: 'Overview',
    items: [{ label: 'Dashboard', icon: LayoutDashboard, permission: 'dashboard', to: { name: 'dashboard' } }],
  },
  {
    label: 'People',
    items: [
      { label: 'Admission enquiries', icon: UserPlus, permission: 'visitors.index', to: { name: 'enquiries' } },
      { label: 'Students', icon: GraduationCap, permission: 'students.index', to: { name: 'students' } },
      { label: 'Guardians', icon: Users, permission: 'guardian.index', to: { name: 'guardians' } },
      { label: 'Teachers', icon: Presentation, permission: 'teacher.index', to: { name: 'teachers' } },
      { label: 'Employees', icon: BriefcaseBusiness, permission: 'employee.index', to: { name: 'employees' } },
    ],
  },
  {
    label: 'Academics',
    items: [
      { label: 'Classes and sections', icon: School, permission: ['manage-classes.index', 'manage-sections.index'], to: { name: 'classes' } },
      { label: 'Subjects', icon: BookOpen, permission: 'manage-subjects.index', to: { name: 'subjects' } },
      { label: 'Timetable', icon: CalendarClock, permission: 'routines.index', to: { name: 'timetable' } },
      { label: 'Exams', icon: ClipboardList, permission: 'exam.index', to: { name: 'exams' } },
      { label: 'Results', icon: Award, permission: 'manage-result.index', to: { name: 'results' } },
      { label: 'Quizzes', icon: ListChecks, permission: 'quizzes.index', to: { name: 'quizzes' } },
      { label: 'Student reviews', icon: Star, permission: 'student-reviews.make', to: { name: 'student-reviews' } },
      { label: 'Promotions', icon: ArrowUpRight, permission: ['student-migrations.index', 'student-migrations.get'], to: { name: 'promotions' } },
    ],
  },
  {
    label: 'Attendance',
    items: [
      { label: 'Students', icon: CalendarCheck, permission: 'student-attendance.index', to: { name: 'attendance-students' } },
      { label: 'Teachers', icon: UserCheck, permission: 'teacher-attendance.index', to: { name: 'attendance-teachers' } },
      { label: 'Employees', icon: UserCheck, permission: 'employee-attendance.index', to: { name: 'attendance-employees' } },
      { label: 'Leave', icon: CalendarOff, permission: 'attendance-leave.index', to: { name: 'attendance-leave' } },
    ],
  },
  {
    label: 'Finance',
    items: [
      { label: 'Fees', icon: Wallet, permission: 'fee.index', to: { name: 'fees' } },
      { label: 'Expenses', icon: HandCoins, permission: 'expense.index', to: { name: 'expenses' } },
      { label: 'Vouchers', icon: ReceiptText, permission: 'vouchers.index', to: { name: 'vouchers' } },
      { label: 'Vendors', icon: Store, permission: 'vendors.index', to: { name: 'vendors' } },
      { label: 'Items', icon: Package, permission: 'items.index', to: { name: 'items' } },
    ],
  },
  {
    label: 'Communication',
    items: [
      { label: 'Notice board', icon: Megaphone, permission: 'noticeboard.index', to: { name: 'notices' } },
      { label: 'Messages', icon: MessageSquare, permission: 'msg-notifications.index', to: { name: 'messages' } },
      { label: 'Message log', icon: History, permission: ['msg-notifications.msg.log', 'smsnotifications.history'], to: { name: 'message-log' } },
      // Everyone has their own notifications (the classic page needed no permission either).
      { label: 'Notifications', icon: Bell, permission: [], to: { name: 'notifications' } },
    ],
  },
  {
    label: 'Library',
    items: [{ label: 'Books', icon: LibraryBig, permission: 'library.index', to: { name: 'library' } }],
  },
  {
    label: 'Reports',
    items: [
      { label: 'Fee reports', icon: ChartColumn, permission: 'fee-collection-reports.index', to: { name: 'fee-reports' } },
      { label: 'Exam reports', icon: ChartColumn, permission: 'exam-reports.index', to: { name: 'exam-reports' } },
      { label: 'Performance', icon: TrendingUp, permission: ['student-performance.index', 'staff-performance.index'], to: { name: 'performance' } },
      { label: 'Seats', icon: Armchair, permission: 'seatsreport', to: { name: 'seats' } },
    ],
  },
  {
    label: 'Administration',
    items: [
      { label: 'Users', icon: UserCog, permission: 'users.index', to: { name: 'users' } },
      { label: 'Roles', icon: ShieldCheck, permission: 'roles.index', to: { name: 'roles' } },
      { label: 'Academic sessions', icon: CalendarRange, permission: DEVELOPER, to: { name: 'academic-sessions' } },
      { label: 'Default fees', icon: SlidersHorizontal, permission: 'fee-scenario.index', to: { name: 'fee-scenario' } },
      { label: 'Exam grades', icon: BadgePercent, permission: 'exam-grades.index', to: { name: 'grades' } },
      { label: 'System settings', icon: Settings, permission: 'system-setting.index', to: { name: 'settings' } },
    ],
  },
]

/** Only the groups and items the user may open. */
export function visibleNavigation(can: (rule: string | string[]) => boolean): NavGroup[] {
  return navigation
    .map((group) => ({ ...group, items: group.items.filter((item) => can(item.permission)) }))
    .filter((group) => group.items.length > 0)
}
