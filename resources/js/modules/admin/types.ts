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

export interface GeneralSettings {
  name: string
  title: string
  address: string
  contact_name: string | null
  contact_no: string | null
  contact_email: string | null
  bank_name: string
  bank_address: string
  bank_account_no: string
  chalan_term_and_Condition: string | null
  show_chalan_terms: boolean
  show_bank_copy: boolean
  show_chalan_barcode: boolean
  percentage_decimal_places: number
  logo_url: string | null
}
export type GeneralSettingsInput = Omit<GeneralSettings, 'logo_url'>

export interface PlanSettings {
  student_capacity: number | null
  validity: string | null
  available_sms: number | null
  sms_validity: string | null
}

/** Saved connections. Passwords, tokens and secrets never come back: only whether one is saved. */
export interface IntegrationSettings {
  smtp: { mailer: string | null; host: string | null; port: number | null; from_address: string | null; username: string | null; encryption: 'tls' | 'ssl' | null; has_password: boolean }
  sms: { provider: 'lifetimesms' | null; url: string | null; sender: string | null; has_api_token: boolean; has_api_secret: boolean }
  whatsapp: { provider: 'whatsapp business' | null; url: string | null; phone_id: string | null; type: string | null; has_api_token: boolean }
}

/** What is sent to save the connections. An empty password, token or secret keeps the saved one. */
export interface IntegrationSettingsInput {
  smtp?: { mailer: string | null; host: string | null; port: number | null; from_address: string | null; username: string | null; password: string | null; encryption: 'tls' | 'ssl' | null }
  sms?: { provider: 'lifetimesms' | null; url: string | null; api_token: string | null; api_secret: string | null; sender: string | null }
  whatsapp?: { provider: 'whatsapp business' | null; url: string | null; api_token: string | null; phone_id: string | null; type: string | null }
}

export interface AlertSetting {
  id: number
  name: string
  label: string
  mail: boolean
  sms: boolean
  whatsapp: boolean
}

export interface SystemInvoice {
  id: number
  /** YYYY-MM */
  month: string
  amount: string
  status: string
  paid_on: string | null
}

export interface DisplaySettings {
  date_format: string
  time_format: string
}

export interface SchoolSettings {
  general: GeneralSettings
  /** Older test data may leave it out; the page then shows the defaults. */
  display?: DisplaySettings
  plan: PlanSettings
  integrations: IntegrationSettings
  alerts: AlertSetting[]
  invoices: SystemInvoice[]
}

export interface ModuleSettings {
  groups: Array<{ module: string; permissions: Array<{ name: string; label: string }> }>
  allowed: string[]
}
