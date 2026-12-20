/** Address of a printable report; it opens in a new tab and uses the school's print templates. */
export function printUrl(report: string, params: Record<string, number | number[] | undefined>): string {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (Array.isArray(value)) for (const item of value) query.append(`${key}[]`, String(item))
    else if (value !== undefined) query.append(key, String(value))
  }
  return `/print/exams/${report}?${query.toString()}`
}
