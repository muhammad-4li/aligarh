import { describe, expect, it } from 'vitest'
import { z } from 'zod'
import { cleanEmail, cleanPhone, emailField, emailSuggestion, formatCnic, formatPhone, hasPhone, cnicProblem, isPersonName, phoneField, phoneProblem, requiredPhoneField, whatsappLink } from '../contact'

describe('phones', () => {
  it('keeps digits and a leading +, and shows them grouped', () => {
    expect(cleanPhone(' 0300-123 4567 ')).toBe('03001234567')
    expect(cleanPhone('+92 (300) 1234567')).toBe('+923001234567')
    expect(formatPhone('03001234567')).toBe('0300-1234567')
    expect(formatPhone('02134567890')).toBe('021-34567890')
    expect(formatPhone('+923001234567')).toBe('+92 300-1234567')
    expect(formatPhone('Ask the office')).toBe('Ask the office')
    expect(formatPhone(null)).toBe('')
  })

  it('says what is wrong with a number that cannot be right', () => {
    expect(phoneProblem('03001234567')).toBe('')
    expect(phoneProblem('0300123456')).toContain('11 digits')
    expect(phoneProblem('+92300123')).toContain('+92')
    expect(phoneProblem('021345')).toContain('area code')
    expect(phoneProblem('')).toBe('')
  })

  it('treats a mobile without its 0, as older records have it, as the same number', () => {
    expect(formatPhone('3001234567')).toBe('0300-1234567')
    expect(cleanPhone('3001234567')).toBe('03001234567')
    expect(cleanPhone('(300) 123-4567')).toBe('03001234567')
    expect(cleanPhone('0092 300 1234567')).toBe('+923001234567')
    expect(cleanPhone('+92 0300 1234567')).toBe('+923001234567')
    expect(whatsappLink('3001234567')).toBe('https://wa.me/923001234567')
    expect(['0345-1234567', '3451234567', '+923451234567', '0345'].map((typed) => hasPhone('Tariq (0345-1234567)', typed))).toEqual([true, true, true, true])
    expect(hasPhone('Tariq (0345-1234567)', '0346')).toBe(false)
  })

  it('refuses what cannot be a phone number (the same list as tests/Unit/PhoneTest.php)', () => {
    for (const good of ['', '03001234567', '3001234567', '021-34567890', '0213456789', '+923001234567', '923001234567', '+971501234567', '0800-12345', '111-222-333']) expect([good, phoneProblem(good)]).toEqual([good, ''])
    for (const bad of ['34534563456', '0300123456', '030012345678', '+92300123', '021345', '45678901', '12345678', '00000000000', 'Ask the office', '0300-1234567 ext 2']) expect([bad, phoneProblem(bad) !== '']).toEqual([bad, true])
    expect(formatPhone('34534563456')).toBe('34534563456')
    expect(formatPhone('030012345678')).toBe('030012345678')
  })

  it('checks phone fields in forms', () => {
    const schema = z.object({ phone: phoneField(), callback: requiredPhoneField('Enter a phone number to call them back.') })
    expect(schema.parse({ phone: '', callback: '0300-1234567' })).toEqual({ phone: null, callback: '03001234567' })
    const failed = schema.safeParse({ phone: '0300', callback: '' })
    expect(failed.success).toBe(false)
    expect(failed.error!.issues.map((issue) => issue.message)).toEqual(['A mobile number has 11 digits, e.g. 0300-1234567.', 'Enter a phone number to call them back.'])
  })
})

describe('emails', () => {
  it('saves without spaces in lower case and spots slips in well-known domains', () => {
    expect(cleanEmail(' Ali.Khan@Gmail.com ')).toBe('ali.khan@gmail.com')
    expect(emailSuggestion('ali@gmial.com')).toBe('ali@gmail.com')
    expect(emailSuggestion('ali@yaho.com')).toBe('ali@yahoo.com')
    expect(emailSuggestion('ali@gmail.com')).toBeNull()
    expect(emailSuggestion('ali@school.edu.pk')).toBeNull()
    const schema = z.object({ email: emailField() })
    expect(schema.parse({ email: 'Ali@Example.com' })).toEqual({ email: 'ali@example.com' })
    expect(schema.parse({ email: '' })).toEqual({ email: null })
    expect(schema.safeParse({ email: 'ali@' }).success).toBe(false)
  })
})

describe('names', () => {
  it('have letters and no digits', () => {
    expect(['Ali Tariq', "O'Neil-Khan", 'محمد علی', '', null].map(isPersonName)).toEqual([true, true, true, true, true])
    expect(['123', 'Ali 2', '--'].map(isPersonName)).toEqual([false, false, false])
  })
})

describe('CNIC', () => {
  it('needs 13 digits, unless it is another number with letters', () => {
    expect([cnicProblem('42101-1234567-1'), cnicProblem('AB1234567'), cnicProblem('')]).toEqual(['', '', ''])
    expect(cnicProblem('42101-12')).toContain('13 digits')
  })

  it('shows 13 digits with dashes and leaves anything else as saved', () => {
    expect(formatCnic('4210112345671')).toBe('42101-1234567-1')
    expect(formatCnic('AB123456')).toBe('AB123456')
    expect(formatCnic(null)).toBe('')
  })
})
