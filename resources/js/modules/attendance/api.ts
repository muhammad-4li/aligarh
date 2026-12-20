import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { AttendanceKind, PersonType } from './kinds'
import type { AttendanceReport, AttendanceSheet, Leave, LeaveInput, Mark, PersonOption, SheetQuery } from './types'

export async function getSheet(kind: AttendanceKind, query: SheetQuery): Promise<AttendanceSheet> {
  const { data } = await http.get<ApiResource<AttendanceSheet>>(`/attendance/${kind}`, { params: query })
  return data.data
}

export async function saveSheet(kind: AttendanceKind, query: SheetQuery, records: Array<{ id: number; status: Mark | null }>): Promise<AttendanceSheet> {
  const { data } = await http.put<ApiResource<AttendanceSheet>>(`/attendance/${kind}`, { ...query, records })
  return data.data
}

export async function getReport(kind: AttendanceKind, query: { month: string; class_id?: number; section_id?: number }): Promise<AttendanceReport> {
  const { data } = await http.get<ApiResource<AttendanceReport>>(`/attendance/${kind}/report`, { params: query })
  return data.data
}

export async function listLeaves(params: ListParams): Promise<Paginated<Leave>> {
  const { data } = await http.get<Paginated<Leave>>('/attendance/leaves', { params: listQuery({ ...params }) })
  return data
}

export async function saveLeave(id: number | null, payload: LeaveInput): Promise<Leave> {
  const { data } = id
    ? await http.put<ApiResource<Leave>>(`/attendance/leaves/${id}`, payload)
    : await http.post<ApiResource<Leave>>('/attendance/leaves', payload)
  return data.data
}

export async function deleteLeave(id: number): Promise<void> {
  await http.delete(`/attendance/leaves/${id}`)
}

/** People to choose from when adding a leave. Teachers come without a detail line. */
export async function listPeople(type: PersonType): Promise<PersonOption[]> {
  const { data } = await http.get<ApiResource<Array<PersonOption | { id: number; name: string }>>>(`/lookups/${type}s`)
  return data.data.map((person) => ({ detail: null, ...person }))
}
