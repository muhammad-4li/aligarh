import { describe, expect, it } from 'vitest'
import { formatDate, parseApiDate, toApiDate } from '../dates'

describe('dates', () => {
  it('reads only real YYYY-MM-DD dates', () => {
    expect(parseApiDate('2025-04-01')?.format('YYYY-MM-DD')).toBe('2025-04-01')
    expect(parseApiDate('01/04/2025')).toBeNull()
    expect(parseApiDate('2025-02-30')).toBeNull()
    expect(parseApiDate(null)).toBeNull()
  })

  it('shows dates as 1 Apr 2025', () => {
    expect(formatDate('2025-04-01')).toBe('1 Apr 2025')
    expect(formatDate('')).toBe('')
  })

  it('sends dates as YYYY-MM-DD', () => {
    expect(toApiDate(new Date(2026, 2, 31))).toBe('2026-03-31')
    expect(toApiDate(null)).toBeNull()
  })
})

describe('monthLabels', () => {
  it('shows the year only where a new year starts', async () => {
    const { monthLabels } = await import('../charts')
    expect(monthLabels(['2025-11', '2025-12', '2026-01', '2026-02'])).toEqual(['Nov', 'Dec', "Jan '26", 'Feb'])
  })
})
