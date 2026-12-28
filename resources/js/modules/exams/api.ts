import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { GridChange } from '@/components/grid/types'
import type { ClassMarks, ClassMarksGrid, Exam, ExamInput, ExamRemarks, IdName, MarkPart, PartMark, Quiz, QuizInput, QuizResults, SubjectMarks } from './types'

export async function listExams(): Promise<{ exams: Exam[]; kinds: IdName[] }> {
  const { data } = await http.get<{ data: Exam[]; kinds: IdName[] }>('/exams')
  return { exams: data.data, kinds: data.kinds }
}

export async function saveExam(id: number | null, payload: ExamInput): Promise<Exam> {
  const { data } = id ? await http.put<ApiResource<Exam>>(`/exams/${id}`, payload) : await http.post<ApiResource<Exam>>('/exams', payload)
  return data.data
}

export async function listActiveExams(): Promise<IdName[]> {
  const { data } = await http.get<ApiResource<IdName[]>>('/lookups/exams')
  return data.data
}

export async function getClassMarks(examId: number, classId: number): Promise<ClassMarks> {
  const { data } = await http.get<ApiResource<ClassMarks>>(`/exams/${examId}/marks`, { params: { class_id: classId } })
  return data.data
}

export async function getClassMarksGrid(examId: number, classId: number): Promise<ClassMarksGrid> {
  const { data } = await http.get<ApiResource<ClassMarksGrid>>(`/exams/${examId}/classes/${classId}/marks`)
  return data.data
}

export async function saveClassMarksGrid(examId: number, classId: number, changes: GridChange[]): Promise<ClassMarksGrid> {
  const { data } = await http.put<ApiResource<ClassMarksGrid>>(`/exams/${examId}/classes/${classId}/marks`, { changes })
  return data.data
}

export async function getSubjectMarks(examId: number, subjectId: number): Promise<SubjectMarks> {
  const { data } = await http.get<ApiResource<SubjectMarks>>(`/exams/${examId}/marks/${subjectId}`)
  return data.data
}

export async function saveSubjectMarks(examId: number, subjectId: number, payload: { parts: MarkPart[]; students: Array<{ id: number; marks: PartMark[] }> }): Promise<SubjectMarks> {
  const { data } = await http.put<ApiResource<SubjectMarks>>(`/exams/${examId}/marks/${subjectId}`, payload)
  return data.data
}

export async function getRemarks(examId: number, classId: number): Promise<ExamRemarks> {
  const { data } = await http.get<ApiResource<ExamRemarks>>(`/exams/${examId}/remarks`, { params: { class_id: classId } })
  return data.data
}

export async function saveRemarks(examId: number, classId: number, remarks: Array<{ student_id: number; remarks: string | null }>): Promise<ExamRemarks> {
  const { data } = await http.put<ApiResource<ExamRemarks>>(`/exams/${examId}/remarks`, { class_id: classId, remarks })
  return data.data
}

/** Every subject of a class, also those without exams. */
export async function listClassSubjects(classId: number): Promise<IdName[]> {
  const { data } = await http.get<ApiResource<IdName[]>>('/lookups/subjects', { params: { class_id: classId, all: 1 } })
  return data.data
}

export async function listQuizzes(params: ListParams): Promise<Paginated<Quiz>> {
  const { data } = await http.get<Paginated<Quiz>>('/quizzes', { params: listQuery({ ...params }) })
  return data
}

export async function saveQuiz(id: string | null, payload: QuizInput): Promise<Quiz> {
  const { data } = id ? await http.put<ApiResource<Quiz>>(`/quizzes/${id}`, payload) : await http.post<ApiResource<Quiz>>('/quizzes', payload)
  return data.data
}

export async function deleteQuiz(id: string): Promise<void> {
  await http.delete(`/quizzes/${id}`)
}

export async function getQuizResults(id: string): Promise<QuizResults> {
  const { data } = await http.get<ApiResource<QuizResults>>(`/quizzes/${id}/results`)
  return data.data
}

export async function saveQuizResults(id: string, results: Array<{ student_id: number; present: boolean; marks: number | null }>): Promise<QuizResults> {
  const { data } = await http.put<ApiResource<QuizResults>>(`/quizzes/${id}/results`, { results })
  return data.data
}
