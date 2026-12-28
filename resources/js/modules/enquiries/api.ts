import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { Enquiry, EnquiryInput } from './types'

/** Every previous school given, from the last list request. */
export const previousSchools = ref<string[]>([])

export async function listEnquiries(params: ListParams): Promise<Paginated<Enquiry>> {
  const { data } = await http.get<Paginated<Enquiry> & { schools: string[] }>('/enquiries', { params: listQuery({ ...params }) })
  previousSchools.value = data.schools
  return data
}

export async function getEnquiry(id: number): Promise<Enquiry> {
  const { data } = await http.get<ApiResource<Enquiry>>(`/enquiries/${id}`)
  return data.data
}

export async function addEnquiry(payload: EnquiryInput): Promise<Enquiry> {
  const { data } = await http.post<ApiResource<Enquiry>>('/enquiries', payload)
  return data.data
}

export async function updateEnquiry(id: number, payload: EnquiryInput): Promise<Enquiry> {
  const { data } = await http.put<ApiResource<Enquiry>>(`/enquiries/${id}`, payload)
  return data.data
}

export async function deleteEnquiry(id: number): Promise<void> {
  await http.delete(`/enquiries/${id}`)
}

/** Admitting needs `students.add`, or `students.create.visitor` when it starts from an enquiry. */
export const admitPermissions = ['students.add', 'students.create.visitor']
