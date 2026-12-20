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
  /** Only on a guardian's invoices. */
  student?: IdName | null
}

export interface AdditionalFeeInput {
  name: string
  amount: number
  one_time: boolean
  active: boolean
}

/** What the admit and edit forms send. Admitting uses gr_number and the fees; editing uses gr_no. */
export interface StudentInput {
  name: string
  father_name: string
  gender: 'Male' | 'Female'
  date_of_birth: string
  place_of_birth: string | null
  religion: string | null
  phone: string | null
  email: string | null
  address: string | null
  guardian_id: number
  guardian_relation: string
  class_id?: number
  section_id?: number
  gr_number?: string
  gr_no?: string
  date_of_admission: string
  date_of_enrolled: string
  receipt_no: string | null
  last_school: string | null
  seeking_class: string | null
  enquiry_id?: number
  tuition_fee?: number
  late_fee?: number
  discount?: number
  additional_fees?: AdditionalFeeInput[]
}

export interface AdmissionInfo {
  capacity: number | null
  studying: number
  places_left: number | null
  /** The school's default fees for a new student (whole rupees). */
  default_fees?: { tuition_fee: number; late_fee: number; additional_fees: Array<{ name: string; amount: number; one_time: boolean; active: boolean }> }
}

export interface CertificateTemplate {
  key: string
  title: string
  html: string
}

export interface Certificate {
  id: number
  title: string
  html: string
  student: IdName | null
  updated_at: string | null
}

export interface InterviewAnswer {
  q: string
  a: string
}

export interface ParentInterviewInput {
  father_qualification: string | null
  mother_qualification: string | null
  father_occupation: string | null
  mother_occupation: string | null
  other_job_father: string | null
  other_job_mother: string | null
  monthly_income: number | null
  family_structure: string | null
  parents_living: string | null
  boys: number
  girls: number
  questions: InterviewAnswer[]
  questions_montessori: InterviewAnswer[]
  remarks: string | null
}

export interface ParentInterview extends ParentInterviewInput {
  saved: boolean
  student: { id: number; name: string; gender: string | null }
  options: { qualifications: string[]; family_structures: string[]; parents_living: string[] }
}

export interface IdCard {
  student: {
    id: number
    name: string
    father_name: string | null
    gr_no: string | null
    class: string | null
    section: string | null
    session: string | null
    address: string | null
    phone: string | null
    issued_on: string | null
    photo_url: string | null
  }
  school: { name: string | null; address: string | null; phone: string | null; logo_url: string | null }
}

export interface PromotionStudent {
  id: number
  name: string
  gr_no: string | null
  father_name: string | null
  section: { id: number; name: string } | null
  /** Already in the new session. */
  moved: boolean
}

export interface SeatsCounts {
  /** Admitted before the session and still studying. */
  before: number
  admitted: number
  left: number
  now: number
}

export interface SeatsRow {
  class: { id: number; name: string }
  section: { id: number; name: string; nick_name: string }
  capacity: number
  /** Without a fee discount. */
  regular: SeatsCounts
  /** With a fee discount. */
  discounted: SeatsCounts
  studying: number
  /** Below zero when the section is over capacity. */
  vacant: number
}
