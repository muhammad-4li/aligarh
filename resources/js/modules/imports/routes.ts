import type { RouteRecordRaw } from 'vue-router'
import { importKinds } from './kinds'
import type { ImportType } from './types'

export const importRoutes: RouteRecordRaw[] = (Object.keys(importKinds) as ImportType[]).map((type) => ({
  path: importKinds[type].path,
  name: `import-${type}`,
  component: () => import('./pages/ImportPage.vue'),
  props: { type },
  meta: { title: importKinds[type].title, permission: importKinds[type].permission, navName: importKinds[type].list.name },
}))
