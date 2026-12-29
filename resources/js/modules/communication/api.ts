import { formatPhone } from '@/lib/contact'
import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { MessageInput, MessageLogEntry, MessagePreview, MessageSetup, Notice, NoticeInput, NotificationItem, SmsHistoryEntry } from './types'

export async function listNotices(status?: 'running' | 'ended'): Promise<Notice[]> {
  const { data } = await http.get<ApiResource<Notice[]>>('/notices', { params: status ? { 'filter[status]': status } : {} })
  return data.data
}

export async function addNotice(payload: NoticeInput): Promise<Notice> {
  const { data } = await http.post<ApiResource<Notice>>('/notices', payload)
  return data.data
}

export async function deleteNotice(id: number): Promise<void> {
  await http.delete(`/notices/${id}`)
}

export async function getMessageSetup(): Promise<MessageSetup> {
  const { data } = await http.get<ApiResource<MessageSetup>>('/messages/setup')
  return data.data
}

export async function previewMessage(payload: MessageInput): Promise<MessagePreview> {
  const { data } = await http.post<ApiResource<MessagePreview>>('/messages/preview', payload)
  return data.data
}

export async function sendMessage(payload: MessageInput): Promise<{ queued: number; without_contact: number }> {
  const { data } = await http.post<ApiResource<{ queued: number; without_contact: number }>>('/messages', payload)
  return data.data
}

export async function listMessageLogs(params: ListParams): Promise<Paginated<MessageLogEntry>> {
  const { data } = await http.get<Paginated<MessageLogEntry>>('/message-logs', { params: listQuery({ ...params }) })
  return data
}

export async function listSmsHistory(params: ListParams): Promise<Paginated<SmsHistoryEntry>> {
  const { data } = await http.get<Paginated<SmsHistoryEntry>>('/sms-history', { params: listQuery({ ...params }) })
  return data
}

/** Unread notifications of the signed-in user, from the last list request. */
export const unreadNotifications = ref(0)

export async function listNotifications(params: ListParams): Promise<Paginated<NotificationItem>> {
  const { data } = await http.get<Paginated<NotificationItem> & { unread: number }>('/notifications', { params: listQuery({ ...params }) })
  unreadNotifications.value = data.unread
  return data
}

export async function readNotification(id: number): Promise<void> {
  await http.post(`/notifications/${id}/read`)
}

export async function readAllNotifications(): Promise<void> {
  await http.post('/notifications/read-all')
}

export interface RecipientOption {
  id: number
  name: string
  detail: string | null
}

/** Everyone of one kind, for picking one person to message. */
export async function listRecipients(type: 'student' | 'guardian' | 'teacher' | 'employee'): Promise<RecipientOption[]> {
  const { data } = await http.get<ApiResource<Array<{ id: number; name: string; detail?: string | null; phone?: string | null }>>>(`/lookups/${type}s`)
  return data.data.map((person) => ({ id: person.id, name: person.name, detail: person.detail ?? (formatPhone(person.phone) || null) }))
}
