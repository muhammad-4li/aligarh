export interface IdName {
  id: number
  name: string
}

export interface StudentListItem {
  id: number
  name: string
  father_name: string | null
  gr_no: string
  gender: string | null
  phone: string | null
  class: IdName | null
  section: IdName | null
  guardian: IdName | null
  date_of_admission: string | null
  active: boolean
  photo_url: string | null
  monthly_fee?: string
  fee_status?: 'paid' | 'unpaid' | 'none'
}
