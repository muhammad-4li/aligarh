/** One column of the entry grid. Every cell is text; '' means nothing entered. */
export interface GridColumn {
  key: string
  label: string
  /** Columns next to each other with the same group share a heading, e.g. a subject over its parts. */
  group?: string
  /** Small text under the label, e.g. "out of 60". */
  hint?: string
  /** Tailwind width of the cell; w-24 when left out. */
  width?: string
  align?: 'left' | 'right'
  /** Fixed choices: the cell is a list instead of a text box. */
  options?: Array<{ value: string; label: string }>
  inputmode?: 'text' | 'numeric' | 'decimal' | 'tel'
  maxlength?: number
  /** Shown, never typed in. */
  readonly?: boolean
  /** Tidies what was typed or pasted, e.g. "Absent" to "A", "03/09/2015" to "2015-09-03". */
  clean?: (text: string) => string
  /** How the saved text reads, e.g. "2015-09-03" as "3 Sep 2015". */
  show?: (text: string) => string
  /** What is wrong with this text, or null. `other` gives the row's text in another column. */
  check?: (text: string, other: (column: string) => string) => string | null
}

export interface GridRow {
  id: number
  name: string
  /** Under the name, e.g. the GR number. */
  detail?: string | null
  /** The saved texts by column key. */
  cells: Record<string, string>
}

/** One changed cell, as App\Support\GridChanges reads it. */
export interface GridChange {
  row: number
  column: string
  from: string
  to: string
}
