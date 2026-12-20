export interface Book {
  id: number
  title: string
  author: string | null
  edition: string | null
  publisher: string | null
  description: string | null
  /** Copies in the library. */
  qty: number | null
  /** Price of one copy, e.g. "850.00". */
  rate: string | null
}

export interface BookInput {
  title: string
  author: string | null
  edition: string | null
  publisher: string | null
  description: string | null
  qty: number
  /** Whole rupees. */
  rate: number | null
}
