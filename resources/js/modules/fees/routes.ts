import type { RouteRecordRaw } from 'vue-router'

export const feeRoutes: RouteRecordRaw[] = [
  {
    path: 'fees',
    name: 'fees',
    component: () => import('./pages/InvoicesPage.vue'),
    meta: { title: 'Fees', permission: 'fee.index' },
  },
  {
    path: 'fees/invoices/:id(\\d+)',
    name: 'invoice',
    component: () => import('./pages/InvoicePage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Invoice', permission: 'fee.index', navName: 'fees' },
  },
]
