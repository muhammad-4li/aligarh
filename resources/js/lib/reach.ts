import { cleanEmail, cleanPhone, formatPhone, isEmail, phoneProblem, whatsappLink } from './contact'

/*
 * Whether a saved phone or email can be used to reach someone, for every call, WhatsApp and email link:
 *   ready    it works: `href` opens it
 *   wrong    something is saved but it cannot work, so it needs correcting (shown in yellow)
 *   missing  nothing to use (shown faded)
 * `reason` says why it is not ready, in words for the person using the app.
 */
export type Reach = { state: 'ready'; href: string } | { state: 'wrong' | 'missing'; reason: string }
export type ReachKind = 'phone' | 'whatsapp' | 'email'
type Saved = string | null | undefined

const blank = (value: Saved): boolean => !(value ?? '').trim()

function phone(value: Saved): Reach {
  if (blank(value)) return { state: 'missing', reason: 'No phone number saved.' }
  const problem = phoneProblem(value)
  return problem ? { state: 'wrong', reason: `${formatPhone(value)} is not right. ${problem}` } : { state: 'ready', href: `tel:${cleanPhone(value)}` }
}

function whatsapp(value: Saved): Reach {
  const call = phone(value)
  if (call.state !== 'ready') return call
  // A Pakistani number must be a mobile (3…); abroad there is no telling, so the link is offered.
  const number = cleanPhone(value)
  const abroad = number.startsWith('+') && !number.startsWith('+92')
  const href = abroad || /^(\+?92|0)3/.test(number) ? whatsappLink(value) : null
  return href ? { state: 'ready', href } : { state: 'missing', reason: `${formatPhone(value)} is not a mobile number, so it has no WhatsApp.` }
}

function email(value: Saved): Reach {
  if (blank(value)) return { state: 'missing', reason: 'No email address saved.' }
  const address = cleanEmail(value)
  return isEmail(address) ? { state: 'ready', href: `mailto:${address}` } : { state: 'wrong', reason: `${value} is not a valid email address.` }
}

export function reach(kind: ReachKind, value: Saved): Reach {
  return { phone, whatsapp, email }[kind](value)
}
