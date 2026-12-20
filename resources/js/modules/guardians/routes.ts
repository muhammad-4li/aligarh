import type { RouteRecordRaw } from 'vue-router'

export const guardianRoutes: RouteRecordRaw[] = [
  {
    path: 'guardians',
    name: 'guardians',
    component: () => import('./pages/GuardianListPage.vue'),
    meta: { title: 'Guardians', permission: 'guardian.index' },
  },
  {
    path: 'guardians/:id(\\d+)',
    name: 'guardian',
    component: () => import('./pages/GuardianProfilePage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Guardian', permission: 'guardian.profile', navName: 'guardians' },
  },
]
