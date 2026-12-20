import type { RouteRecordRaw } from 'vue-router'

export const financeRoutes: RouteRecordRaw[] = [
  { path: 'expenses', name: 'expenses', component: () => import('./pages/ExpensesPage.vue'), meta: { title: 'Expenses', permission: 'expense.index' } },
  { path: 'vendors', name: 'vendors', component: () => import('./pages/VendorsPage.vue'), meta: { title: 'Vendors', permission: 'vendors.index' } },
  { path: 'items', name: 'items', component: () => import('./pages/ItemsPage.vue'), meta: { title: 'Items', permission: 'items.index' } },
  { path: 'vouchers', name: 'vouchers', component: () => import('./pages/VouchersPage.vue'), meta: { title: 'Vouchers', permission: 'vouchers.index' } },
  { path: 'vouchers/new', name: 'voucher-new', component: () => import('./pages/VoucherFormPage.vue'), meta: { title: 'New voucher', permission: 'vouchers.add', navName: 'vouchers' } },
  {
    path: 'vouchers/:id(\\d+)', name: 'voucher', component: () => import('./pages/VoucherPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }), meta: { title: 'Voucher', permission: ['vouchers.detail', 'vouchers.edit'], navName: 'vouchers' },
  },
  {
    path: 'vouchers/:id(\\d+)/edit', name: 'voucher-edit', component: () => import('./pages/VoucherFormPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }), meta: { title: 'Edit voucher', permission: 'vouchers.edit', navName: 'vouchers' },
  },
]
