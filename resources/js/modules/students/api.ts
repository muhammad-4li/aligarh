import { http, listQuery } from '@/lib/http'
import type { ListParams, Paginated } from '@/types/api'
import type { ApiResource } from '@/types/api'
import type {
  AdmissionInfo, Certificate, PromotionStudent, SeatsRow, IdCard, CertificateTemplate, ParentInterview, ParentInterviewInput, StudentInput, StudentInvoice, StudentListItem, StudentProfile,
} from './types'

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

export async function getAdmissionInfo(): Promise<AdmissionInfo> {
  const { data } = await http.get<ApiResource<AdmissionInfo>>('/students/admission-info')
  return data.data
}

export async function admitStudent(payload: StudentInput): Promise<StudentProfile> {
  const { data } = await http.post<ApiResource<StudentProfile>>('/students', payload)
  return data.data
}

export async function updateStudent(id: number, payload: StudentInput): Promise<StudentProfile> {
  const { data } = await http.put<ApiResource<StudentProfile>>(`/students/${id}`, payload)
  return data.data
}

export async function uploadPhoto(id: number, photo: File): Promise<StudentProfile> {
  const body = new FormData()
  body.append('photo', photo)
  const { data } = await http.post<ApiResource<StudentProfile>>(`/students/${id}/photo`, body)
  return data.data
}

export async function removePhoto(id: number): Promise<StudentProfile> {
  const { data } = await http.delete<ApiResource<StudentProfile>>(`/students/${id}/photo`)
  return data.data
}

export async function getCertificateTemplates(studentId: number): Promise<CertificateTemplate[]> {
  const { data } = await http.get<ApiResource<CertificateTemplate[]>>(`/students/${studentId}/certificate-templates`)
  return data.data
}

export async function getCertificate(id: number): Promise<Certificate> {
  const { data } = await http.get<ApiResource<Certificate>>(`/certificates/${id}`)
  return data.data
}

export async function addCertificate(studentId: number, payload: { title: string; html: string }): Promise<Certificate> {
  const { data } = await http.post<ApiResource<Certificate>>(`/students/${studentId}/certificates`, payload)
  return data.data
}

export async function updateCertificate(id: number, payload: { title: string; html: string }): Promise<Certificate> {
  const { data } = await http.put<ApiResource<Certificate>>(`/certificates/${id}`, payload)
  return data.data
}

export async function getInterview(studentId: number): Promise<ParentInterview> {
  const { data } = await http.get<ApiResource<ParentInterview>>(`/students/${studentId}/interview`)
  return data.data
}

export async function saveInterview(studentId: number, payload: ParentInterviewInput): Promise<ParentInterview> {
  const { data } = await http.put<ApiResource<ParentInterview>>(`/students/${studentId}/interview`, payload)
  return data.data
}

export async function getIdCard(studentId: number): Promise<IdCard> {
  const { data } = await http.get<ApiResource<IdCard>>(`/students/${studentId}/id-card`)
  return data.data
}

/** Pages of the classic screens, until each is rebuilt. */
export const classic = {
  profile: (id: number) => `/students/profile/${id}`,
  newInvoice: (id: number) => `/app/fees/new?student=${id}`,
  challan: (invoiceId: number) => `/print/fees/chalan/${invoiceId}`,
  invoice: (invoiceId: number) => `/print/fees/invoice/${invoiceId}`,
}

export async function listPromotionStudents(params: { from_session: number; from_class: number; to_session: number }): Promise<PromotionStudent[]> {
  const { data } = await http.get<ApiResource<PromotionStudent[]>>('/promotions/students', { params })
  return data.data
}

export async function promoteStudents(payload: { from_session: number; to_session: number; from_class: number; moves: Array<{ student_id: number; section_id: number }> }): Promise<{ moved: number }> {
  const { data } = await http.post<ApiResource<{ moved: number }>>('/promotions', payload)
  return data.data
}

export async function getSeatsReport(): Promise<{ session: { id: number; title: string }; rows: SeatsRow[] }> {
  const { data } = await http.get<ApiResource<{ session: { id: number; title: string }; rows: SeatsRow[] }>>('/reports/seats')
  return data.data
}
