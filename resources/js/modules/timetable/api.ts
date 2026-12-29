import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { Period, PeriodInput, TeacherTimetable, Timetable } from './types'

export async function getTimetable(classId: number, sectionId?: number): Promise<Timetable> {
  const { data } = await http.get<ApiResource<Timetable>>('/timetable', { params: { class_id: classId, section_id: sectionId } })
  return data.data
}

export async function getTeacherTimetable(teacherId: number): Promise<TeacherTimetable> {
  const { data } = await http.get<ApiResource<TeacherTimetable>>(`/timetable/teachers/${teacherId}`)
  return data.data
}

export async function savePeriod(id: number | null, payload: PeriodInput): Promise<Period> {
  const { data } = id
    ? await http.put<ApiResource<Period>>(`/timetable/periods/${id}`, payload)
    : await http.post<ApiResource<Period>>('/timetable/periods', payload)
  return data.data
}

/** Copies subjects and times; `skipped` says which periods were left out, and why. */
export async function copyTimetable(fromSectionId: number, toSectionId: number): Promise<{ made: number; skipped: string[] }> {
  const { data } = await http.post<ApiResource<{ made: number; skipped: string[] }>>('/timetable/copy', { from_section_id: fromSectionId, to_section_id: toSectionId })
  return data.data
}

export async function deletePeriod(id: number): Promise<void> {
  await http.delete(`/timetable/periods/${id}`)
}
