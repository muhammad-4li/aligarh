export interface Column {
  key: string
  label: string
  /** Server column name to sort by (defaults to key); leave out to make the column unsortable. */
  sort?: string | true
  align?: 'left' | 'right' | 'center'
  /** Hide on small screens; the row still shows it in the stacked card. */
  class?: string
  /** Show as the bold first line of the stacked card on phones. */
  primary?: boolean
}
