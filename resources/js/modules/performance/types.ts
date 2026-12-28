export type Ratings = Record<string, number>

export interface ReviewPoint {
  key: string
  label: string
}

export interface ReviewStudent {
  id: number
  name: string
  gr_no: string | null
  photo_url: string | null
  /** null when the student is not rated for the month. */
  ratings: Ratings | null
  comment: string | null
}

export interface StudentReviews {
  /** YYYY-MM */
  month: string
  points: ReviewPoint[]
  students: ReviewStudent[]
}

export interface ReviewsQuery {
  month: string
  class_id: number
  section_id?: number
}

export interface StudentReviewInput {
  student_id: number
  ratings: Ratings | null
  comment: string | null
}
