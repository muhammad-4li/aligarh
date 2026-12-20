export interface IdName {
  id: number
  name: string
}

export interface Enquiry {
  id: number
  name: string
  father_name: string
  gender: string
  class: IdName | null
  phone: string | null
  email: string | null
  date_of_visiting: string | null
  date_of_birth: string | null
  place_of_birth: string | null
  religion: string | null
  address: string | null
  last_school: string | null
  seeking_class: string | null
  remarks: string | null
  /** Set once the child is admitted from this enquiry. */
  student: IdName | null
}

export interface EnquiryInput {
  name: string
  father_name: string
  gender: 'Male' | 'Female'
  class_id: number
  phone: string
  email: string | null
  date_of_visiting: string
  date_of_birth: string | null
  place_of_birth: string | null
  religion: string | null
  address: string | null
  last_school: string | null
  seeking_class: string | null
  remarks: string | null
}
