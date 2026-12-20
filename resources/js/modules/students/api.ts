import { http, listQuery } from '@/lib/http'
import type { ListParams, Paginated } from '@/types/api'
import type { StudentListItem } from './types'

export async function listStudents(params: ListParams): Promise<Paginated<StudentListItem>> {
  const { data } = await http.get<Paginated<StudentListItem>>('/students', { params: listQuery({ ...params }) })
  return data
}

/** Pages of the classic screens, until each is rebuilt. */
export const classic = {
  admit: '/students',
  profile: (id: number) => `/students/profile/${id}`,
  edit: (id: number) => `/students/edit/${id}`,
  idCard: (id: number) => `/students/id-card/${id}`,
  newInvoice: (id: number) => `/fee/create?gr_no=${id}`,
  guardian: (id: number) => `/guardians/profile/${id}`,
}
