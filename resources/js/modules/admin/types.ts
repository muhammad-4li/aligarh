export interface IdName {
  id: number
  name: string
}

export interface StaffUser {
  id: number
  /** Sign-in name. */
  name: string
  email: string
  type: 'teacher' | 'employee'
  /** The teacher or employee the sign-in belongs to. */
  person: IdName | null
  role: IdName | null
  active: boolean
  /** Sessions this sign-in may open. */
  allow_session: number[]
}

export interface StaffUserOptions {
  roles: IdName[]
  sessions: Array<{ id: number; title: string }>
  /** Teachers and employees without a sign-in yet. */
  teachers: Array<IdName & { email: string | null }>
  employees: Array<IdName & { email: string | null }>
}

export interface StaffUserInput {
  type: 'teacher' | 'employee'
  person_id: number
  name: string
  email: string
  password: string
  password_confirmation: string
  active: boolean
  role_id: number
  allow_session: number[]
}

export interface StaffUserUpdate {
  active: boolean
  role_id: number
  allow_session: number[]
  password?: string | null
  password_confirmation?: string | null
}

export interface RoleSummary {
  id: number
  name: string
  users: number
  permissions: number
  created_on: string | null
}

export interface RoleDetail {
  id: number
  name: string
  users: number
  permissions: string[]
}

export interface PermissionGroup {
  module: string
  permissions: Array<{ name: string; label: string; needs: string[] }>
}
