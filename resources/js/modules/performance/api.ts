import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type {
  AttendanceAnalysis, AttentionReport, ClassReport, ClassStudentsReport, PerformanceRules, PerformanceRulesInput, ReportQuery,
  ReviewsQuery, StudentReport, StudentReviewInput, StudentReviews, SubjectReport,
} from './types'

export async function getStudentReviews(query: ReviewsQuery): Promise<StudentReviews> {
  const { data } = await http.get<ApiResource<StudentReviews>>('/student-reviews', { params: query })
  return data.data
}

export async function saveStudentReviews(query: ReviewsQuery, reviews: StudentReviewInput[]): Promise<StudentReviews> {
  const { data } = await http.put<ApiResource<StudentReviews>>('/student-reviews', { ...query, reviews })
  return data.data
}

async function report<T>(path: string, params: ReportQuery): Promise<T> {
  const { data } = await http.get<ApiResource<T>>(`/performance/${path}`, { params })
  return data.data
}
export const getStudentReport = (id: number, query: ReportQuery) => report<StudentReport>(`students/${id}`, query)
export const getClassReport = (id: number, query: ReportQuery) => report<ClassReport>(`classes/${id}`, query)
export const getClassStudents = (id: number, query: ReportQuery) => report<ClassStudentsReport>(`classes/${id}/students`, query)
export const getSubjectReport = (classId: number, subjectId: number, query: ReportQuery) => report<SubjectReport>(`classes/${classId}/subjects/${subjectId}`, query)
export const getAttention = (query: ReportQuery) => report<AttentionReport>('attention', query)
export const getAttendanceAnalysis = (query: ReportQuery) => report<AttendanceAnalysis>('attendance', query)

export async function getPerformanceRules(): Promise<PerformanceRules> {
  const { data } = await http.get<ApiResource<PerformanceRules>>('/settings/performance')
  return data.data
}

export async function savePerformanceRules(rules: PerformanceRulesInput): Promise<PerformanceRules> {
  const { data } = await http.put<ApiResource<PerformanceRules>>('/settings/performance', rules)
  return data.data
}
