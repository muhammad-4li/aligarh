import { describe, expect, it } from 'vitest'
import { formatMoney, money, sum, toApiMoney } from '../money'

describe('money', () => {
  it('adds without float errors', () => {
    expect(sum(['0.10', '0.20']).toFixed(2)).toBe('0.30')
    expect(sum(['1500.00', 250, null, undefined, '']).toFixed(2)).toBe('1750.00')
  })

  it('formats rupees with grouping', () => {
    expect(formatMoney('1500.00')).toBe('Rs 1,500')
    expect(formatMoney('1234567')).toBe('Rs 1,234,567')
    expect(formatMoney('1500.5')).toBe('Rs 1,500.50')
    expect(formatMoney(-250)).toBe('-Rs 250')
    expect(formatMoney(null)).toBe('Rs 0')
  })

  it('sends two decimals to the API', () => {
    expect(toApiMoney('1500')).toBe('1500.00')
    expect(toApiMoney(money('0.1').plus('0.2'))).toBe('0.30')
  })
})
