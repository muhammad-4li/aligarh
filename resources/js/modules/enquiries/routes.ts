import type { RouteRecordRaw } from 'vue-router'

export const enquiryRoutes: RouteRecordRaw[] = [
  {
    path: 'enquiries',
    name: 'enquiries',
    component: () => import('./pages/EnquiryListPage.vue'),
    meta: { title: 'Admission enquiries', permission: 'visitors.index' },
  },
  {
    path: 'enquiries/:id(\\d+)',
    name: 'enquiry',
    component: () => import('./pages/EnquiryPage.vue'),
    props: (route) => ({ id: Number(route.params.id) }),
    meta: { title: 'Admission enquiry', permission: 'visitors.profile', navName: 'enquiries' },
  },
]
