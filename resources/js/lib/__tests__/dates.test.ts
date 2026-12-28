import { describe, expect, it } from 'vitest'
import { afterEach } from 'vitest'
import { entryFormat, formatDate, formatDateTime, formatTime, parseApiDate, parseTypedDate, setDisplayFormats, toApiDate } from '../dates'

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

  describe('the school\'s chosen format', () => {
    afterEach(() => setDisplayFormats(null, null))

    it('shows every date, time and moment the way the school chose', () => {
      setDisplayFormats('DD/MM/YYYY', 'HH:mm')
      expect(formatDate('2025-10-14')).toBe('14/10/2025')
      expect(formatTime('14:30:00')).toBe('14:30')
      expect(formatDateTime('2025-10-14 14:30:00')).toBe('14/10/2025, 14:30')
      // A part of a date asked for by name keeps its own pattern.
      expect(formatDate('2025-10-14', 'MMMM YYYY')).toBe('October 2025')
    })

    it('falls back to 14 Oct 2025 and 12-hour time for an unknown pattern', () => {
      setDisplayFormats('Y-m-d<script>', 'nope')
      expect(formatDate('2025-10-14')).toBe('14 Oct 2025')
      expect(formatTime('14:30')).toBe('2:30 PM')
    })

    it('never guesses at a date that is not ISO', () => {
      expect(formatDate('01/04/2025')).toBe('')
    })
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

  it('reads a typed date in the school\'s order, with or without zeros', () => {
    expect(entryFormat('D MMM YYYY')).toBe('DD/MM/YYYY')
    expect(entryFormat('MMM D, YYYY')).toBe('MM/DD/YYYY')
    expect(entryFormat('DD.MM.YYYY')).toBe('DD.MM.YYYY')
    expect(parseTypedDate('09/03/2015', 'D MMM YYYY')).toBe('2015-03-09')
    expect(parseTypedDate('9-3-2015', 'D MMM YYYY')).toBe('2015-03-09')
    expect(parseTypedDate('3/9/2015', 'MMM D, YYYY')).toBe('2015-03-09')
    expect(parseTypedDate('2015-03-09', 'DD/MM/YYYY')).toBe('2015-03-09')
    expect(parseTypedDate('9 Mar 2015', 'D MMM YYYY')).toBe('2015-03-09')
    expect(parseTypedDate('31/02/2015', 'DD/MM/YYYY')).toBeNull()
    expect(parseTypedDate('09/03/15', 'DD/MM/YYYY')).toBeNull()
    expect(parseTypedDate('soon', 'DD/MM/YYYY')).toBeNull()
  })
})
