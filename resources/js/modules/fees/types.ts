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

/** An unpaid invoice on the collection sheet. */
export type InvoiceToCollect = Pick<FeeInvoiceSummary, 'id' | 'student' | 'months' | 'due_date' | 'net' | 'late_fee'>

export interface InvoicesToCollect {
  invoices: InvoiceToCollect[]
  refused: Array<{ id: number; reason: string }>
}

export interface NewInvoiceAmounts {
  tuition: string
  others: Array<{ name: string; amount: string; onetime: boolean }>
  total: string
  discount: string
  arrears: string
  net: string
  late_fee: string
}

export interface NewInvoicePreview {
  student: IdName & { gr_no: string | null; class: IdName | null }
  /** Why no invoice can be made now. */
  blocked: string | null
  last_invoice: { id: number; due_date: string | null } | null
  months: Array<{ month: string; invoice_id: number | null }>
  monthly: { tuition: string; discount: string }
  amounts: NewInvoiceAmounts
}

export interface BulkInvoiceResult {
  made: Array<{ id: number; student: IdName; net: string }>
  skipped: Array<{ student: IdName; reason: string }>
}

export interface StudentFee {
  student: IdName
  tuition_fee: string
  late_fee: string
  discount: string
  /** Tuition plus the other fees that are on, each month. */
  total: string
  net: string
  additional_fees: Array<{ id: number; name: string; amount: string; one_time: boolean; active: boolean }>
}

export interface StudentFeeInput {
  tuition_fee: number
  late_fee: number
  discount: number
  additional_fees: Array<{ id?: number | null; name: string; amount: number; one_time: boolean; active: boolean }>
}

export interface InvoiceEditInput {
  issue_date: string
  due_date: string
  months: string[]
  lines: Array<{ name: string; amount: number }>
  discount: number
  late_fee: number
}

export interface FeeScenarioFee {
  name: string
  amount: number
  one_time: boolean
  active: boolean
}

/** The school's default fees. Whole rupees; total = tuition + the other fees that are on. */
export interface FeeScenario {
  tuition_fee: number
  late_fee: number
  additional_fees: FeeScenarioFee[]
  total: number
  /** Students studying now. */
  studying: number
}

export interface FeeScenarioInput {
  apply_to: 'new' | 'all'
  tuition_fee: number
  late_fee: number
  additional_fees: FeeScenarioFee[]
}
