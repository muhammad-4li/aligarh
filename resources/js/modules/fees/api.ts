import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { FeeInvoice, FeeInvoiceSummary, PaymentInput } from './types'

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
