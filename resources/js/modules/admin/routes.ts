import type { RouteRecordRaw } from 'vue-router'

export const adminRoutes: RouteRecordRaw[] = [
  { path: 'users', name: 'users', component: () => import('./pages/UsersPage.vue'), meta: { title: 'Users', permission: 'users.index' } },
  { path: 'roles', name: 'roles', component: () => import('./pages/RolesPage.vue'), meta: { title: 'Roles', permission: 'roles.index' } },
  { path: 'roles/new', name: 'role-new', component: () => import('./pages/RoleFormPage.vue'), meta: { title: 'New role', permission: 'roles.create', navName: 'roles' } },
  {
    path: 'roles/:id(\\d+)', name: 'role', component: () => import('./pages/RoleFormPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }), meta: { title: 'Role', permission: 'roles.index', navName: 'roles' },
  },
  { path: 'settings', name: 'settings', component: () => import('./pages/SettingsPage.vue'), meta: { title: 'System settings', permission: 'system-setting.index' } },
]
