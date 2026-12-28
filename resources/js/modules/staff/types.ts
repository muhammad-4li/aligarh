export interface IdName {
  id: number
  name: string
}

export interface StaffMember {
  id: number
  name: string
  gender: string | null
  phone: string | null
  email: string | null
  date_of_joining: string | null
  photo_url: string | null
  has_login: boolean
  login_active?: boolean | null
  address?: string | null
  id_card?: string | null
  qualification?: string | null
  /** Teachers. */
  subject?: string | null
  /** Sections they are class teacher of, e.g. "Class 5 A". */
  class_teacher_of?: string[]
  subjects_count?: number
  periods_count?: number
  father_name?: string | null
  husband_name?: string | null
  /** Employees. */
  role?: string | null
  // One person's page only:
  religion?: string | null
  salary?: string
  date_of_birth?: string | null
  teaches?: { classes: IdName[]; sections: IdName[]; subjects: IdName[] }
}

export interface StaffInput {
  name: string
  gender: 'Male' | 'Female'
  email: string | null
  phone: string | null
  address: string | null
  salary: number
  date_of_birth: string | null
  date_of_joining: string | null
  id_card: string | null
  religion: string | null
  qualification: string | null
  subject?: string | null
  f_name?: string | null
  husband_name?: string | null
  role?: string | null
}
