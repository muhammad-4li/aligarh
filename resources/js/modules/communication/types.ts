export interface Notice {
  id: number
  title: string
  notice: string
  /** Last day it shows. */
  till_date: string
  running: boolean
  posted_on: string | null
  posted_by: string | null
}

export interface NoticeInput {
  title: string
  notice: string
  till_date: string
}
