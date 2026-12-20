import { http, listQuery } from '@/lib/http'
import type { GuardianOption } from '@/lib/lookups/guardians'
import type { StudentInvoice } from '@/modules/students/types'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { Guardian, GuardianInput, GuardianListItem } from './types'

export async function listGuardians(params: ListParams): Promise<Paginated<GuardianListItem>> {
  const { data } = await http.get<Paginated<GuardianListItem>>('/guardians', { params: listQuery({ ...params }) })
  return data
}

export async function getGuardian(id: number): Promise<Guardian> {
  const { data } = await http.get<ApiResource<Guardian>>(`/guardians/${id}`)
  return data.data
}

export async function addGuardian(payload: GuardianInput): Promise<GuardianOption> {
  const { data } = await http.post<ApiResource<GuardianOption>>('/guardians', payload)
  return data.data
}

export async function updateGuardian(id: number, payload: GuardianInput): Promise<Guardian> {
  const { data } = await http.put<ApiResource<Guardian>>(`/guardians/${id}`, payload)
  return data.data
}

export async function listGuardianInvoices(id: number): Promise<StudentInvoice[]> {
  const { data } = await http.get<ApiResource<StudentInvoice[]>>(`/guardians/${id}/invoices`)
  return data.data
}
