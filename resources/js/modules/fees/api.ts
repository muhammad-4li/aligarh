import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { BulkInvoiceResult, FeeInvoice, FeeScenario, FeeScenarioInput, FeeInvoiceSummary, InvoiceEditInput, InvoicesToCollect, NewInvoicePreview, PaymentInput, StudentFee, StudentFeeInput } from './types'

export async function listInvoices(params: ListParams): Promise<Paginated<FeeInvoiceSummary>> {
  const { data } = await http.get<Paginated<FeeInvoiceSummary>>('/invoices', { params: listQuery({ ...params }) })
  return data
}

export async function getInvoice(id: number): Promise<FeeInvoice> {
  const { data } = await http.get<ApiResource<FeeInvoice>>(`/invoices/${id}`)
  return data.data
}

export async function payInvoice(id: number, payload: PaymentInput): Promise<FeeInvoice> {
  const { data } = await http.post<ApiResource<FeeInvoice>>(`/invoices/${id}/payment`, payload)
  return data.data
}

/** Unpaid invoices of a class, or the ones with these numbers. */
export async function getInvoicesToCollect(params: { class_id?: string; section_id?: string; ids?: number[] }): Promise<InvoicesToCollect> {
  const { data } = await http.get<ApiResource<InvoicesToCollect>>('/invoices/to-collect', { params: { ...params, ids: params.ids?.join(',') } })
  return data.data
}

export async function recordPayments(payments: Array<PaymentInput & { id: number }>): Promise<{ count: number; total: string }> {
  const { data } = await http.post<ApiResource<{ count: number; total: string }>>('/invoices/payments', { payments })
  return data.data
}

export async function removePayment(id: number): Promise<FeeInvoice> {
  const { data } = await http.delete<ApiResource<FeeInvoice>>(`/invoices/${id}/payment`)
  return data.data
}

/** Printable documents; they open in a new tab with the school's print templates. */
export const printLinks = {
  challan: (id: number) => `/print/fees/chalan/${id}`,
  receipt: (id: number) => `/print/fees/invoice/${id}`,
  /** A class's invoices on one page, narrowed by the invoice list's filters. */
  classInvoices: (classId: number | string, filters: Record<string, string | undefined> = {}) => {
    const others = Object.entries(filters).filter((entry): entry is [string, string] => entry[0] !== 'class_id' && !!entry[1])
    return `/print/fees/invoices?${new URLSearchParams([['class_id', String(classId)], ...others])}`
  },
  familyChallan: (guardianId: number | string) => `/print/fees/family-chalan/${guardianId}`,
  report: (name: 'receipts' | 'daily' | 'freeship' | 'unpaid' | 'yearly', params: Record<string, string | number | undefined> = {}) => {
    const query = new URLSearchParams(Object.entries(params).filter((entry): entry is [string, string | number] => entry[1] !== undefined && entry[1] !== '').map(([key, value]) => [key, String(value)]))
    return `/print/fees/reports/${name}${query.size ? `?${query}` : ''}`
  },
}

export async function previewInvoice(studentId: number, months: string[], overrides: { tuition?: number | null; discount?: number | null } = {}): Promise<NewInvoicePreview> {
  const params: Record<string, unknown> = { months }
  if (overrides.tuition !== undefined && overrides.tuition !== null) params.tuition = overrides.tuition
  if (overrides.discount !== undefined && overrides.discount !== null) params.discount = overrides.discount
  const { data } = await http.get<ApiResource<NewInvoicePreview>>(`/students/${studentId}/new-invoice`, { params })
  return data.data
}

export async function createInvoice(studentId: number, payload: { months: string[]; issue_date: string; due_date: string; tuition?: number | null; discount?: number | null }): Promise<FeeInvoice> {
  const { data } = await http.post<ApiResource<FeeInvoice>>(`/students/${studentId}/invoices`, payload)
  return data.data
}

export async function createBulkInvoices(payload: { class_id?: number; guardian_id?: number; months: string[]; issue_date: string; due_date: string }): Promise<BulkInvoiceResult> {
  const { data } = await http.post<ApiResource<BulkInvoiceResult>>('/invoices/bulk', payload)
  return data.data
}

export async function updateInvoice(id: number, payload: InvoiceEditInput): Promise<FeeInvoice> {
  const { data } = await http.put<ApiResource<FeeInvoice>>(`/invoices/${id}`, payload)
  return data.data
}

export async function getStudentFee(studentId: number): Promise<StudentFee> {
  const { data } = await http.get<ApiResource<StudentFee>>(`/students/${studentId}/fees`)
  return data.data
}

export async function saveStudentFee(studentId: number, payload: StudentFeeInput): Promise<StudentFee> {
  const { data } = await http.put<ApiResource<StudentFee>>(`/students/${studentId}/fees`, payload)
  return data.data
}

export async function getFeeScenario(): Promise<FeeScenario> {
  const { data } = await http.get<ApiResource<FeeScenario>>('/fees/scenario')
  return data.data
}

export async function saveFeeScenario(payload: FeeScenarioInput): Promise<{ scenario: FeeScenario; studentsUpdated: number | null }> {
  const { data } = await http.put<ApiResource<FeeScenario> & { students_updated?: number }>('/fees/scenario', payload)
  return { scenario: data.data, studentsUpdated: data.students_updated ?? null }
}
