import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { Exam, ExamInput, IdName } from './types'

export async function listExams(): Promise<{ exams: Exam[]; kinds: IdName[] }> {
  const { data } = await http.get<{ data: Exam[]; kinds: IdName[] }>('/exams')
  return { exams: data.data, kinds: data.kinds }
}

export async function saveExam(id: number | null, payload: ExamInput): Promise<Exam> {
  const { data } = id ? await http.put<ApiResource<Exam>>(`/exams/${id}`, payload) : await http.post<ApiResource<Exam>>('/exams', payload)
  return data.data
}
