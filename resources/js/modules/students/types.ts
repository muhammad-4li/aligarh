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

export interface StudentProfile {
  id: number
  name: string
  father_name: string | null
  gr_no: string
  gender: string | null
  religion: string | null
  phone: string | null
  email: string | null
  address: string | null
  date_of_birth: string | null
  date_of_birth_in_words: string | null
  place_of_birth: string | null
  date_of_admission: string | null
  date_of_enrolled: string | null
  receipt_no: string | null
  last_school: string | null
  seeking_class: string | null
  class: IdName | null
  section: IdName | null
  active: boolean
  date_of_leaving: string | null
  cause_of_leaving: string | null
  photo_url: string | null
  guardian: {
    id: number
    name: string
    relation: string | null
    phone: string | null
    email: string | null
    profession: string | null
    siblings: Array<{ id: number; name: string; gr_no: string; class: string | null; active: boolean }>
  } | null
  certificates: Array<{ id: number; title: string }>
  has_parent_interview: boolean
  fees?: {
    tuition_fee: string
    discount: string
    monthly_fee: string
    late_fee: string
    additional: Array<{ name: string; amount: string; one_time: boolean; active: boolean }>
  }
}

export interface StudentInvoice {
  id: number
  month: string | null
  months: string[]
  issued_on: string | null
  due_date: string | null
  total: string
  discount: string
  net: string
  paid: string
  balance: string
  status: 'paid' | 'partly_paid' | 'unpaid'
  paid_on: string | null
}
