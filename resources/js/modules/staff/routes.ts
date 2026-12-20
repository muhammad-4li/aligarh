import type { RouteRecordRaw } from 'vue-router'
import { staffKinds, type StaffKind } from './kinds'

function routesFor(kind: StaffKind): RouteRecordRaw[] {
  const config = staffKinds[kind]
  const p = config.permission
  return [
    { path: config.path, name: config.path, component: () => import('./pages/StaffListPage.vue'), props: { kind }, meta: { title: config.many, permission: `${p}.index` } },
    { path: `${config.path}/new`, name: `${kind}-new`, component: () => import('./pages/StaffFormPage.vue'), props: { kind }, meta: { title: `Add a ${config.one}`, permission: `${p}.add`, navName: config.path } },
    {
      path: `${config.path}/:id(\\d+)`, name: kind, component: () => import('./pages/StaffProfilePage.vue'),
      props: (route) => ({ kind, id: Number(route.params.id) }), meta: { title: config.many, permission: `${p}.profile`, navName: config.path },
    },
    {
      path: `${config.path}/:id(\\d+)/edit`, name: `${kind}-edit`, component: () => import('./pages/StaffFormPage.vue'),
      props: (route) => ({ kind, id: Number(route.params.id) }), meta: { title: `Edit ${config.one}`, permission: `${p}.edit`, navName: config.path },
    },
  ]
}

export const staffRoutes: RouteRecordRaw[] = [...routesFor('teacher'), ...routesFor('employee')]
