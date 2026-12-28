import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { ReviewsQuery, StudentReviewInput, StudentReviews } from './types'

export async function getStudentReviews(query: ReviewsQuery): Promise<StudentReviews> {
  const { data } = await http.get<ApiResource<StudentReviews>>('/student-reviews', { params: query })
  return data.data
}

export async function saveStudentReviews(query: ReviewsQuery, reviews: StudentReviewInput[]): Promise<StudentReviews> {
  const { data } = await http.put<ApiResource<StudentReviews>>('/student-reviews', { ...query, reviews })
  return data.data
}
