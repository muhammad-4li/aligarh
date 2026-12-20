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

export type Audience = 'students' | 'guardians' | 'teachers' | 'employees'

export interface MessageSetup {
  channels: { sms: boolean; mail: boolean; whatsapp: boolean }
  /** For each audience, the details a message can fill in, written like {student_name}. */
  tokens: Record<Audience, string[]>
}

export interface MessageInput {
  audience: Audience
  /** Students: the whole class. */
  class_id?: number | null
  /** One person; for students the message goes to their guardian. Leave out for everyone. */
  person_id?: number | null
  message: string
}

export interface MessagePreview {
  recipients: number
  /** Left out: neither a phone nor an email saved. */
  without_contact: number
  sample: { name: string; message: string } | null
}

export interface MessageLogEntry {
  id: number
  type: 'sms' | 'mail' | 'whatsapp'
  to: string | null
  message: string | null
  sent: boolean
  status_code: number | null
  detail: string | null
  sent_at: string | null
  sent_by: string | null
}

export interface SmsHistoryEntry {
  id: number
  message: string
  recipients: string[]
  cost: number
  sent_at: string | null
  sent_by: string | null
}

export interface NotificationItem {
  id: number
  text: string
  /** A page of the classic screens, when there is one. */
  link: string | null
  read: boolean
  created_at: string | null
}
