import { http, listQuery } from '@/lib/http'
import type { ListParams, Paginated } from '@/types/api'
import type { ApiResource } from '@/types/api'
import type { StudentInvoice, StudentListItem, StudentProfile } from './types'

export async function listStudents(params: ListParams): Promise<Paginated<StudentListItem>> {
  const { data } = await http.get<Paginated<StudentListItem>>('/students', { params: listQuery({ ...params }) })
  return data
}

export async function getStudent(id: number): Promise<StudentProfile> {
  const { data } = await http.get<ApiResource<StudentProfile>>(`/students/${id}`)
  return data.data
}

export async function recordLeaving(id: number, payload: { date_of_leaving: string; cause_of_leaving: string | null }): Promise<StudentProfile> {
  const { data } = await http.post<ApiResource<StudentProfile>>(`/students/${id}/leave`, payload)
  return data.data
}

export async function listInvoices(id: number): Promise<StudentInvoice[]> {
  const { data } = await http.get<ApiResource<StudentInvoice[]>>(`/students/${id}/invoices`)
  return data.data
}

/** Pages of the classic screens, until each is rebuilt. */
export const classic = {
  admit: '/students',
  profile: (id: number) => `/students/profile/${id}`,
  edit: (id: number) => `/students/edit/${id}`,
  idCard: (id: number) => `/students/id-card/${id}`,
  newInvoice: (id: number) => `/fee/create?gr_no=${id}`,
  guardian: (id: number) => `/guardians/profile/${id}`,
  interview: (id: number) => `/students/interview/${id}`,
  newCertificate: (id: number) => `/students/certificate/new?student_id=${id}`,
  certificate: (id: number) => `/students/certificate/update?certificate_id=${id}`,
  challan: (invoiceId: number) => `/fee/chalan/${invoiceId}`,
  invoice: (invoiceId: number) => `/fee/invoice/${invoiceId}`,
}
