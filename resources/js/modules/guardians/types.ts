export interface IdName {
  id: number
  name: string
}

export interface GuardianListItem {
  id: number
  name: string
  phone: string | null
  email: string | null
  address: string | null
  profession: string | null
  children_studying: number
  children: number
  /** The children studying now, with their class ("Class 5 A"). */
  studying?: Array<{ id: number; name: string; class: string | null; photo_url: string | null }>
}

export interface GuardianChild {
  id: number
  name: string
  gr_no: string | null
  relation: string | null
  gender: string | null
  class: IdName | null
  section: IdName | null
  active: boolean
  photo_url: string | null
  monthly_fee?: string
}

export interface Guardian {
  id: number
  name: string
  phone: string | null
  email: string | null
  address: string | null
  profession: string | null
  income: string | null
  children: GuardianChild[]
  monthly_fee_total?: string
}

export interface GuardianInput {
  name: string
  phone: string | null
  email: string | null
  profession: string | null
  address: string | null
  income: number | null
}
