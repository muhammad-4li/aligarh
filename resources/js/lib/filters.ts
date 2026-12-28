import { formatDate } from './dates'

/** One filter that is on, shown as a small tag. Its X clears all of `keys` (a range has two). */
export interface FilterTag {
  keys: string[]
  label: string
}

type Value = string | undefined

/** Select items cannot use an empty value, so this stands for "no filter". */
export const ALL = 'all'
export const anyOption = (label = 'Any') => ({ value: ALL, label })
/** Choices from names alone, e.g. every job in use. */
export const textOptions = (all: string, names: string[]) => [anyOption(all), ...names.map((name) => ({ value: name, label: name }))]
/** Choices from rows with an id and a name, e.g. classes. */
export const idOptions = (all: string, rows: Array<{ id: number; name: string }>) => [anyOption(all), ...rows.map((row) => ({ value: String(row.id), label: row.name }))]

/** Changes some of a table's filters and keeps the rest; ALL or nothing switches one off. */
export function filterSetter(state: { filters: Record<string, Value> }) {
  return (patch: Record<string, string | null | undefined>): void => {
    const clean = Object.entries(patch).map(([key, value]) => [key, value === ALL || !value ? undefined : value])
    state.filters = { ...state.filters, ...Object.fromEntries(clean) }
  }
}

/** A tag for a filter with fixed choices, or null when it is off (or a link holds a value we don't know). */
export function choiceTag(key: string, value: Value, options: Array<{ value: string; label: string }>, name?: string): FilterTag | null {
  const label = value ? options.find((option) => option.value === value)?.label : undefined
  return label ? { keys: [key], label: name ? `${name}: ${label}` : label } : null
}

/** A tag for a filter whose value is its own name (a job, an author), so it shows even when no row has it any more. */
export function textTag(key: string, value: Value, name: string): FilterTag | null {
  return value ? { keys: [key], label: `${name}: ${value}` } : null
}

function range(name: string, from: string, to: string): string {
  if (from && to) return from === to ? `${name}: ${from}` : `${name}: ${from} to ${to}`
  return from ? `${name}: from ${from}` : `${name}: up to ${to}`
}

/** A tag for a pair of filters, e.g. due_from and due_to. */
export function dateTag(name: string, keys: [string, string], from: Value, to: Value): FilterTag | null {
  const [first, last] = [formatDate(from), formatDate(to)]
  return first || last ? { keys, label: range(name, first, last) } : null
}

export function numberTag(name: string, keys: [string, string], from: Value, to: Value, show: (value: string) => string = (value) => value): FilterTag | null {
  return from || to ? { keys, label: range(name, from ? show(from) : '', to ? show(to) : '') } : null
}

export function tagList(...tags: Array<FilterTag | null | false>): FilterTag[] {
  return tags.filter((tag): tag is FilterTag => !!tag)
}
