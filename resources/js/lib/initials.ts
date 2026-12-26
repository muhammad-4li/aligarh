/**
 * Initials for an avatar with no photo, from the words of the name:
 * "Ayesha Siddiqui" → "AS", "Muhammad Ali Khan" → "MK" (first and last word), "Bilal" → "BI",
 * "M. Ali" → "MA". Titles such as Mr, Mrs, Dr and Prof are skipped. Letters of any script count.
 */
const TITLES = new Set(['mr', 'mrs', 'ms', 'miss', 'dr', 'prof', 'sir', 'madam', 'engr'])

export function initialsOf(name: string | null | undefined): string {
  const words = (name ?? '')
    .split(/[\s._-]+/)
    .map((word) => word.replace(/[^\p{L}\p{N}]/gu, ''))
    .filter(Boolean)
  const named = words.filter((word, index) => !(TITLES.has(word.toLowerCase()) && index < words.length - 1))
  if (named.length === 0) return '?'
  const letters = (word: string) => [...word]
  if (named.length === 1) return letters(named[0]!).slice(0, 2).join('').toLocaleUpperCase()
  return (letters(named[0]!)[0]! + letters(named.at(-1)!)[0]!).toLocaleUpperCase()
}

const TONES = [
  'bg-navy-100 text-navy-800 dark:bg-navy-800 dark:text-navy-100',
  'bg-gold-100 text-gold-900 dark:bg-gold-900/60 dark:text-gold-100',
  'bg-success-soft text-success',
  'bg-info-soft text-info',
  'bg-warning-soft text-warning',
  'bg-danger-soft text-danger',
]

/** The same name always gets the same soft colour, so people are easy to tell apart in a list. */
export function avatarTone(name: string | null | undefined): string {
  let hash = 0
  for (const char of (name ?? '').trim().toLowerCase()) hash = (hash * 31 + char.codePointAt(0)!) >>> 0
  return TONES[hash % TONES.length]!
}
