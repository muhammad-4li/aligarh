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
  {
    path: 'fees/new',
    name: 'invoice-new',
    component: () => import('./pages/NewInvoicePage.vue'),
    meta: { title: 'New invoice', permission: 'fee.create', navName: 'fees' },
  },
  {
    path: 'fees/collect',
    name: 'fees-collect',
    component: () => import('./pages/CollectionPage.vue'),
    meta: { title: 'Collect fees', permission: 'fee.collect.store', navName: 'fees' },
  },
  {
    path: 'fees/classes',
    name: 'class-fees',
    component: () => import('./pages/ClassFeesPage.vue'),
    meta: { title: 'Class fees', permission: 'fee.update', navName: 'fees' },
  },
  {
    path: 'fees/bulk',
    name: 'invoices-bulk',
    component: () => import('./pages/BulkInvoicesPage.vue'),
    meta: { title: 'Invoices for many', permission: ['fee.bulk.create.invoice', 'fee.bulk.create.group.invoice'], navName: 'fees' },
  },
  {
    path: 'fees/invoices/:id(\\d+)/edit',
    name: 'invoice-edit',
    component: () => import('./pages/InvoiceEditPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Edit invoice', permission: 'fee.edit.invoice.post', navName: 'fees' },
  },
  {
    path: 'fees/reports',
    name: 'fee-reports',
    component: () => import('./pages/FeeReportsPage.vue'),
    meta: { title: 'Fee reports', permission: 'fee-collection-reports.index' },
  },
  {
    path: 'fees/default-fees',
    name: 'fee-scenario',
    component: () => import('./pages/FeeScenarioPage.vue'),
    meta: { title: 'Default fees', permission: 'fee-scenario.index' },
  },
]
