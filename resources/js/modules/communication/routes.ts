import type { RouteRecordRaw } from 'vue-router'

export const communicationRoutes: RouteRecordRaw[] = [
  { path: 'messages', name: 'messages', component: () => import('./pages/MessagesPage.vue'), meta: { title: 'Messages', permission: 'msg-notifications.index' } },
  { path: 'messages/log', name: 'message-log', component: () => import('./pages/MessageLogPage.vue'), meta: { title: 'Message log', permission: ['msg-notifications.msg.log', 'smsnotifications.history'], navName: 'messages' } },
  { path: 'notifications', name: 'notifications', component: () => import('./pages/NotificationsPage.vue'), meta: { title: 'Notifications' } },
  { path: 'notices', name: 'notices', component: () => import('./pages/NoticesPage.vue'), meta: { title: 'Notice board', permission: 'noticeboard.index' } },
]
