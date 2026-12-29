import { Mask } from 'maska'
import { z } from 'zod'

/*
 * Phone numbers, email addresses, CNIC numbers and names: how they are typed, checked and shown.
 *
 * Phones are kept as digits only (with a leading + for an international number), as the SMS
 * service needs them; they are shown grouped, e.g. 0300-1234567, 021-34567890 or +92 300-1234567.
 * Older records hold a mobile without its 0 (3001234567), as the classic screens save it: that is the
 * same number as 03001234567. The server has the same rules in app/Support/Phone.php.
 */

/** The pattern for what has been typed so far (# is a digit). */
export function phoneMask(typed: string): string {
  const value = typed.replace(/[^\d+]/g, '')
  if (value.startsWith('+92')) return '+92 ###-#######'
  if (value.startsWith('+')) return '+### ### ### ### ###'
  if (value.startsWith('03')) return '####-#######'
  if (value.startsWith('0800')) return '####-#####'
  if (value.startsWith('0')) return '###-########'
  if (value.startsWith('92')) return '## ###-#######'
  if (value.startsWith('111')) return '###-###-###'
  return '############'
}

/** Puts right what people leave out while typing: 3… is a mobile without its 0, 00 is +, "+92 0300" has a 0 too many. */
export function typedPhone(typed: string): string {
  const value = typed.replace(/[^\d+]/g, '')
  if (/^3\d{0,9}$/.test(value)) return `0${value}`
  if (/^00[1-9]/.test(value)) return `+${value.slice(2)}`
  if (value.startsWith('+920')) return `+92${value.slice(4)}`
  return typed
}

/** Digits only, with the leading + kept and the 0 of a mobile put back: "0300-123 4567" and "3001234567" → "03001234567". */
export function cleanPhone(value: string | null | undefined): string {
  const text = (value ?? '').trim()
  const digits = text.replace(/\D/g, '')
  if (!digits) return ''
  if (text.startsWith('+') || /^00[1-9]\d{7}/.test(digits)) return `+${digits.replace(/^00/, '')}`.replace(/^\+920/, '+92')
  return digits.replace(/^3\d{9}$/, '0$&')
}

/** A phone as people read it; anything that is not a phone number is shown as it was saved. */
export function formatPhone(value: string | null | undefined): string {
  if (!value) return ''
  if (/[^\d+\s().-]/.test(value)) return value
  const clean = cleanPhone(value)
  if (!clean) return value
  const shown = new Mask({ mask: phoneMask(clean) }).masked(clean)
  // A wrong number that is too long for its pattern must not lose digits.
  return shown.replace(/\D/g, '').length === clean.replace(/\D/g, '').length ? shown : value
}

/** Why a phone number cannot be right, or '' when it looks fine (or is empty). */
export function phoneProblem(value: string | null | undefined): string {
  if (!(value ?? '').trim()) return ''
  const clean = cleanPhone(value)
  if (!clean || /[^\d+\s().-]/.test(value ?? '')) return 'Use digits only, e.g. 0300-1234567.'
  const digits = clean.replace('+', '').length
  if (/^\+?(\d)\1+$/.test(clean)) return 'This is not a real phone number.'
  if (clean.startsWith('03')) return digits === 11 ? '' : 'A mobile number has 11 digits, e.g. 0300-1234567.'
  if (clean.startsWith('+92')) return digits === 12 ? '' : 'Enter +92 and the 10 digits after the first 0, e.g. +92 300-1234567.'
  if (clean.startsWith('+')) return digits >= 8 && digits <= 15 ? '' : 'Enter the country code and the whole number.'
  if (/^(0800\d{5}|111\d{6}|92\d{10})$/.test(clean)) return ''
  if (clean.startsWith('0')) return digits === 10 || digits === 11 ? '' : 'Enter the area code and number, e.g. 021-34567890.'
  return 'Start with 0, e.g. 0300-1234567 or 021-34567890, or with + for another country.'
}

/** Whether this text (typed in a search) is part of the phone in `label`, however either is written. */
export function hasPhone(label: string, typed: string): boolean {
  if (!/^[\d()+-]+$/.test(typed)) return false
  const core = typed.replace(/\D/g, '').replace(/^(0092|92|0)(?=\d{9,})/, '').replace(/^0+/, '')
  return core.length >= 3 && label.replace(/\D/g, '').includes(core)
}

/** A person's name: letters, and no digits. */
export const NAME_PROBLEM = 'A name has letters, not numbers.'
export function isPersonName(value: string | null | undefined): boolean {
  return !value || (/\p{L}/u.test(value) && !/\d/.test(value))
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

/** Why an ID card number cannot be right, or ''. One with letters is a passport or other number. */
export function cnicProblem(value: string | null | undefined): string {
  const text = (value ?? '').trim()
  return !text || /[a-z]/i.test(text) || text.replace(/\D/g, '').length === 13 ? '' : 'A CNIC has 13 digits, e.g. 42101-1234567-1.'
}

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
