import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { Notice, NoticeInput } from './types'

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
