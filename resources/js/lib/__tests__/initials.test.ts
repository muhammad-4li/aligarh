import { describe, expect, it } from 'vitest'
import { avatarTone, initialsOf } from '../initials'

describe('initials for avatars without a photo', () => {
  it('takes the first and last word of the name', () => {
    expect(initialsOf('Ayesha Siddiqui')).toBe('AS')
    expect(initialsOf('Muhammad Ali Khan')).toBe('MK')
    expect(initialsOf('  m. ali ')).toBe('MA')
    expect(initialsOf('Dr. Farah Naz')).toBe('FN')
  })

  it('gives two letters for a one-word name instead of a lone letter', () => {
    expect(initialsOf('developer')).toBe('DE')
    expect(initialsOf('Bilal')).toBe('BI')
  })

  it('copes with other scripts and empty names', () => {
    expect(initialsOf('علی رضا')).toBe('عر')
    expect(initialsOf('')).toBe('?')
    expect(initialsOf(null)).toBe('?')
  })

  it('gives the same colour to the same name', () => {
    expect(avatarTone('Ayesha Siddiqui')).toBe(avatarTone('ayesha siddiqui'))
  })
})
