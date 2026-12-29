import { describe, expect, it } from 'vitest'
import { reach } from '../reach'

const state = (kind: 'phone' | 'whatsapp' | 'email', value: string | null) => reach(kind, value).state

describe('reach', () => {
  it('opens a number or email that can work', () => {
    expect(reach('phone', '0300-1234567')).toEqual({ state: 'ready', href: 'tel:03001234567' })
    expect(reach('whatsapp', '3001234567')).toEqual({ state: 'ready', href: 'https://wa.me/923001234567' })
    expect(reach('whatsapp', '+971501234567')).toEqual({ state: 'ready', href: 'https://wa.me/971501234567' })
    expect(reach('email', ' Ali@Example.com ')).toEqual({ state: 'ready', href: 'mailto:ali@example.com' })
  })

  it('has nothing to open when nothing is saved', () => {
    for (const kind of ['phone', 'whatsapp', 'email'] as const) expect([state(kind, null), state(kind, ''), state(kind, '  ')]).toEqual(['missing', 'missing', 'missing'])
  })

  it('has no WhatsApp for a landline or helpline, which can still be called', () => {
    for (const number of ['021-34567890', '+922134567890', '922134567890', '0800-12345', '111-222-333']) expect([number, state('phone', number), state('whatsapp', number)]).toEqual([number, 'ready', 'missing'])
  })

  it('marks what is saved but cannot work, and says why', () => {
    expect(reach('phone', '0300123456')).toMatchObject({ state: 'wrong', reason: expect.stringContaining('11 digits') })
    expect([state('phone', 'Ask the office'), state('whatsapp', '00000000000'), state('email', 'ali@'), state('email', 'n/a')]).toEqual(['wrong', 'wrong', 'wrong', 'wrong'])
  })
})
