import { Mask } from 'maska'
import { z } from 'zod'

/*
 * Phone numbers, email addresses and CNIC numbers: how they are typed, checked and shown.
 *
 * Phones are kept as digits only (with a leading + for an international number), as the SMS
 * service needs them and as the demo data and older records store them; they are shown grouped,
 * e.g. 0300-1234567, 021-34567890 or +92 300-1234567.
 */

/** The pattern for what has been typed so far (# is a digit). */
export function phoneMask(typed: string): string {
  const value = typed.replace(/[^\d+]/g, '')
  if (value.startsWith('+92')) return '+92 ###-#######'
  if (value.startsWith('+')) return '+### ### ### ### ###'
  if (value.startsWith('03')) return '####-#######'
  if (value.startsWith('0')) return '###-########'
  if (value.startsWith('92')) return '## ###-#######'
  return '###############'
}

/** Digits only, with the leading + kept: "0300-123 4567" → "03001234567". */
export function cleanPhone(value: string | null | undefined): string {
  const text = (value ?? '').trim()
  const digits = text.replace(/\D/g, '')
  return text.startsWith('+') && digits ? `+${digits}` : digits
}

/** A phone as people read it; anything that is not a phone number is shown as it was saved. */
export function formatPhone(value: string | null | undefined): string {
  if (!value) return ''
  if (/[^\d+\s()-]/.test(value)) return value
  const clean = cleanPhone(value)
  return clean ? new Mask({ mask: phoneMask(clean) }).masked(clean) : value
}

/** Why a phone number cannot be right, or '' when it looks fine (or is empty). */
export function phoneProblem(value: string | null | undefined): string {
  const clean = cleanPhone(value)
  if (!clean) return ''
  const digits = clean.replace('+', '').length
  if (clean.startsWith('03') && digits !== 11) return 'A mobile number has 11 digits, e.g. 0300-1234567.'
  if (clean.startsWith('+92') && digits !== 12) return 'Enter +92 and the 10 digits after the first 0, e.g. +92 300-1234567.'
  if (clean.startsWith('0') && (digits < 10 || digits > 11)) return 'Enter the area code and number, e.g. 021-34567890.'
  if (clean.startsWith('+') && (digits < 8 || digits > 15)) return 'Enter the country code and the whole number.'
  if (digits < 7 || digits > 15) return 'Enter the whole phone number.'
  return ''
}

/** A checked phone number for a zod form schema, as digits (see cleanPhone). */
function checkedPhone(required?: string) {
  return z
    .string()
    .trim()
    .refine((value) => !required || cleanPhone(value) !== '', required ?? 'Enter a phone number.')
    .superRefine((value, context) => {
      const problem = phoneProblem(value)
      if (problem) context.addIssue({ code: 'custom', message: problem })
    })
}

/** An optional phone field: empty gives null. */
export function phoneField() {
  return checkedPhone().transform((value) => cleanPhone(value) || null).nullable()
}

/** A phone that must be given, with the message to show when it is empty. */
export function requiredPhoneField(message: string) {
  return checkedPhone(message).transform((value) => cleanPhone(value))
}

const COMMON_DOMAINS = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'live.com']

/** Lower case, no spaces: how an email address is saved. */
export function cleanEmail(value: string | null | undefined): string {
  return (value ?? '').replace(/\s+/g, '').toLowerCase()
}

export function isEmail(value: string): boolean {
  return z.email().safeParse(value).success
}

/** "ali@gmial.com" → "ali@gmail.com": a likely slip in a well-known domain, or null. */
export function emailSuggestion(value: string | null | undefined): string | null {
  const email = cleanEmail(value)
  const at = email.lastIndexOf('@')
  if (at < 1) return null
  const domain = email.slice(at + 1)
  if (!domain || COMMON_DOMAINS.includes(domain)) return null
  const close = COMMON_DOMAINS.find((known) => distance(domain, known) <= 2 && Math.abs(known.length - domain.length) <= 2)
  return close ? `${email.slice(0, at)}@${close}` : null
}

/** An email field for a zod form schema: empty gives null (unless required). */
export function emailField(options: { required?: string; max?: number } = {}) {
  return z
    .string()
    .transform(cleanEmail)
    .refine((value) => !options.required || value !== '', options.required ?? 'Enter an email address.')
    .refine((value) => value.length <= (options.max ?? 255), `Keep this under ${options.max ?? 255} characters.`)
    .refine((value) => value === '' || isEmail(value), 'Enter a valid email address, e.g. name@example.com.')
    .transform((value) => value || null)
    .nullable()
}

/** A Pakistani CNIC as 42101-1234567-1. */
export const CNIC_MASK = '#####-#######-#'

/** A CNIC number with its dashes, or the text as typed when it is not 13 digits (an older record, a passport). */
export function formatCnic(value: string | null | undefined): string {
  const digits = (value ?? '').replace(/\D/g, '')
  return digits.length === 13 && !/[a-z]/i.test(value ?? '') ? new Mask({ mask: CNIC_MASK }).masked(digits) : (value ?? '')
}

/** Edit distance, for spotting a slip in an email domain. */
function distance(a: string, b: string): number {
  const row = Array.from({ length: b.length + 1 }, (_, index) => index)
  for (let i = 1; i <= a.length; i++) {
    let previous = row[0]!
    row[0] = i
    for (let j = 1; j <= b.length; j++) {
      const current = row[j]!
      row[j] = Math.min(row[j]! + 1, row[j - 1]! + 1, previous + (a[i - 1] === b[j - 1] ? 0 : 1))
      previous = current
    }
  }
  return row[b.length]!
}

/** A WhatsApp chat link for a phone, in international form (Pakistani 03… becomes 923…), or null. */
export function whatsappLink(value: string | null | undefined): string | null {
  const clean = cleanPhone(value)
  if (phoneProblem(clean) || !clean) return null
  const international = clean.startsWith('+') ? clean.slice(1) : clean.startsWith('0') ? `92${clean.slice(1)}` : clean
  return international.length >= 10 ? `https://wa.me/${international}` : null
}
