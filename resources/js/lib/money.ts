import Big from 'big.js'

/** Money arrives as a decimal string ("1500.00"). Do all maths with Big, never with floats. */
export type MoneyValue = string | number | Big | null | undefined

export function money(value: MoneyValue): Big {
  if (value === null || value === undefined || value === '') return new Big(0)
  return value instanceof Big ? value : new Big(value)
}

export function sum(values: MoneyValue[]): Big {
  return values.reduce<Big>((total, value) => total.plus(money(value)), new Big(0))
}

// Same grouping as the printed invoices (PHP number_format): 1,234,567.
const grouping = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 })

/**
 * "Rs 1,500" for whole amounts and "Rs 1,500.50" when there are paise. Fees are whole rupees today.
 * Negative amounts show as "-Rs 250".
 */
export function formatMoney(value: MoneyValue, currency = 'Rs'): string {
  const amount = money(value)
  const negative = amount.lt(0)
  const absolute = amount.abs()
  const whole = absolute.round(0, Big.roundDown)
  const fraction = absolute.minus(whole)

  let text = grouping.format(Number(whole.toFixed(0)))
  if (!fraction.eq(0)) {
    text += '.' + fraction.toFixed(2).slice(2)
  }

  return `${negative ? '-' : ''}${currency} ${text}`
}

/** The API sends and receives money as "1500.00". */
export function toApiMoney(value: MoneyValue): string {
  return money(value).toFixed(2)
}
