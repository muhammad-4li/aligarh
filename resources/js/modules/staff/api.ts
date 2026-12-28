import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { StaffKindConfig } from './kinds'
import type { StaffInput, StaffMember } from './types'

/** Every subject (teachers) or role (employees) in use, from the last list request. */
export const staffJobs = ref<string[]>([])

export async function listStaff(kind: StaffKindConfig, params: ListParams): Promise<Paginated<StaffMember>> {
  const { data } = await http.get<Paginated<StaffMember> & { jobs: string[] }>(`/${kind.path}`, { params: listQuery({ ...params }) })
  staffJobs.value = data.jobs
  return data
}

export async function getStaff(kind: StaffKindConfig, id: number): Promise<StaffMember> {
  const { data } = await http.get<ApiResource<StaffMember>>(`/${kind.path}/${id}`)
  return data.data
}

export async function saveStaff(kind: StaffKindConfig, id: number | null, payload: StaffInput): Promise<StaffMember> {
  const { data } = id
    ? await http.put<ApiResource<StaffMember>>(`/${kind.path}/${id}`, payload)
    : await http.post<ApiResource<StaffMember>>(`/${kind.path}`, payload)
  return data.data
}

export async function uploadStaffPhoto(kind: StaffKindConfig, id: number, photo: File): Promise<StaffMember> {
  const body = new FormData()
  body.append('photo', photo)
  const { data } = await http.post<ApiResource<StaffMember>>(`/${kind.path}/${id}/photo`, body)
  return data.data
}

export async function removeStaffPhoto(kind: StaffKindConfig, id: number): Promise<StaffMember> {
  const { data } = await http.delete<ApiResource<StaffMember>>(`/${kind.path}/${id}/photo`)
  return data.data
}
