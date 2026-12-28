import { formatDate } from './dates'

/** One filter that is on, shown as a small tag. Its X clears all of `keys` (a range has two). */
export interface FilterTag {
  keys: string[]
  label: string
}

type Value = string | undefined

/** A tag for a filter with fixed choices, or null when it is off (or a link holds a value we don't know). */
export function choiceTag(key: string, value: Value, options: Array<{ value: string; label: string }>, name?: string): FilterTag | null {
  const label = value ? options.find((option) => option.value === value)?.label : undefined
  return label ? { keys: [key], label: name ? `${name}: ${label}` : label } : null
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
