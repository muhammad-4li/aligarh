import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { BulkInvoiceResult, FeeInvoice, FeeInvoiceSummary, InvoiceEditInput, NewInvoicePreview, PaymentInput, StudentFee, StudentFeeInput } from './types'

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

export async function removePayment(id: number): Promise<FeeInvoice> {
  const { data } = await http.delete<ApiResource<FeeInvoice>>(`/invoices/${id}/payment`)
  return data.data
}

/** Printable documents; they open in a new tab with the school's print templates. */
export const printLinks = {
  challan: (id: number) => `/print/fees/chalan/${id}`,
  receipt: (id: number) => `/print/fees/invoice/${id}`,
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
