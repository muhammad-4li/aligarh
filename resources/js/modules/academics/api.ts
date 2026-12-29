import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { AcademicSessionRow, GradeRow, MarkPart, SchoolClass, SectionDetail, Subject } from './types'

export async function listClasses(): Promise<SchoolClass[]> {
  const { data } = await http.get<ApiResource<SchoolClass[]>>('/classes')
  return data.data
}

export interface ClassInput {
  name: string
  numeric_name: number
  gr_prefix: string
  teacher_id: number | null
}

export async function saveClass(id: number | null, payload: ClassInput): Promise<SchoolClass> {
  const { data } = id ? await http.put<ApiResource<SchoolClass>>(`/classes/${id}`, payload) : await http.post<ApiResource<SchoolClass>>('/classes', payload)
  return data.data
}

export interface SectionInput {
  class_id: number
  name: string
  nick_name: string
  capacity: number
  teacher_id: number | null
}

export async function saveSection(id: number | null, payload: SectionInput): Promise<SectionDetail> {
  const { data } = id ? await http.put<ApiResource<SectionDetail>>(`/sections/${id}`, payload) : await http.post<ApiResource<SectionDetail>>('/sections', payload)
  return data.data
}

export async function listSubjects(classId?: number): Promise<Subject[]> {
  const { data } = await http.get<ApiResource<Subject[]>>('/subjects', { params: classId ? { 'filter[class_id]': classId } : {} })
  return data.data
}

export interface SubjectInput {
  class_id: number
  name: string
  book: string
  teacher_id: number | null
  examinable: boolean
  mark_parts: MarkPart[]
}

export async function saveSubject(id: number | null, payload: SubjectInput): Promise<Subject> {
  const { data } = id ? await http.put<ApiResource<Subject>>(`/subjects/${id}`, payload) : await http.post<ApiResource<Subject>>('/subjects', payload)
  return data.data
}

export interface CopyResult {
  made: number
  /** What was left out, and why. */
  skipped: string[]
}

export async function copySubjects(payload: { from_class_id: number; to_class_id: number; subject_ids: number[]; teachers: boolean }): Promise<CopyResult> {
  const { data } = await http.post<ApiResource<CopyResult>>('/subjects/copy', payload)
  return data.data
}

export async function listAcademicSessions(): Promise<AcademicSessionRow[]> {
  const { data } = await http.get<ApiResource<AcademicSessionRow[]>>('/academic-sessions')
  return data.data
}

export async function addAcademicSession(payload: { start: string; end: string }): Promise<AcademicSessionRow> {
  const { data } = await http.post<ApiResource<AcademicSessionRow>>('/academic-sessions', payload)
  return data.data
}

export async function listGrades(): Promise<GradeRow[]> {
  const { data } = await http.get<ApiResource<GradeRow[]>>('/grades')
  return data.data
}

export async function saveGrades(grades: GradeRow[]): Promise<GradeRow[]> {
  const { data } = await http.put<ApiResource<GradeRow[]>>('/grades', { grades })
  return data.data
}
