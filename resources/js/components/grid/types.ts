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
  /** The text of a readonly column, worked out from the row's other cells. */
  compute?: (row: number, other: (column: string) => string) => string
  /** Checked only when it is changed: an old gap in this column does not stop other changes in the row. */
  lenient?: boolean
  /** Shown faintly while the cell is empty: what an empty cell stands for. */
  placeholder?: string
  /** Tidies what was typed or pasted, e.g. "Absent" to "A", "03/09/2015" to "2015-09-03". */
  clean?: (text: string, row: number, other: (column: string) => string) => string
  /** How the saved text reads, e.g. "2015-09-03" as "3 Sep 2015". */
  show?: (text: string) => string
  /** What is wrong with this text, or null. `other` gives the row's text in another column. */
  check?: (text: string, other: (column: string) => string, row: number) => string | null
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
