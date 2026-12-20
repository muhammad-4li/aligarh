import type { IdName } from '@/modules/exams/types'

export const EXPENSE_TYPES = ['Salary', 'Bills', 'Maintenance', 'Others'] as const
export type ExpenseType = (typeof EXPENSE_TYPES)[number]

/** Money comes as a 2-decimal string, e.g. "12000.00". */
export interface Expense {
  id: number
  type: ExpenseType | string
  description: string | null
  amount: string
  date: string
}

export interface ExpenseInput {
  type: ExpenseType
  description: string
  /** Whole rupees. */
  amount: number
  date: string
}

export interface ExpenseSummary {
  from: string
  to: string
  by_type: Array<{ type: ExpenseType; amount: string; count: number }>
  total: string
  count: number
}

export interface Vendor {
  id: number
  name: string
  contact_person: string
  email: string | null
  phone: string | null
  address: string | null
  /** How many purchase vouchers the vendor has. */
  vouchers: number
}

export interface VendorInput {
  name: string
  contact_person: string
  email: string | null
  phone: string | null
  address: string | null
}

export interface StockItem {
  id: number
  name: string
  category: string
  qty: number | null
  location: string | null
  reorder_level: number | null
  /** At or below the reorder level. */
  low: boolean
}

export interface ItemInput {
  name: string
  category: string
  qty: number | null
  location: string | null
  reorder_level: number | null
}

export interface VoucherSummary {
  id: number
  voucher_no: string
  date: string
  vendor: IdName | null
  amount: string
  lines_count: number
}

export interface PurchaseVoucher extends VoucherSummary {
  lines: Array<{ item: IdName; qty: number; rate: string; amount: string }>
}

export interface VoucherInput {
  vendor_id: number
  voucher_no: string
  date: string
  /** Rate in whole rupees. */
  lines: Array<{ item_id: number; qty: number; rate: number }>
}
