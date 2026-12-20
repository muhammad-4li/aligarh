export interface IdName {
  id: number
  name: string
}

export type InvoiceStatus = 'unpaid' | 'overdue' | 'partly_paid' | 'paid'

export interface FeeInvoiceSummary {
  id: number
  student: (IdName & { gr_no: string | null; class: IdName | null }) | null
  /** "2025-10" */
  months: string[]
  issued_on: string | null
  due_date: string | null
  /** Payable up to the due date; the late fee is added after it. Money is a 2-decimal string. */
  net: string
  late_fee: string
  paid: string
  paid_on: string | null
  status: InvoiceStatus
}

export interface FeeInvoice extends FeeInvoiceSummary {
  lines: Array<{ name: string; amount: string }>
  total: string
  arrears: string
  discount: string
  payable_after_due: string
  method: 'Cash' | 'Chalan' | null
  can_remove_payment: boolean
}

export interface PaymentInput {
  paid_on: string
  amount: number
  method: 'Cash' | 'Chalan'
}
