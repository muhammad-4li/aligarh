import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { Expense, ExpenseInput, ExpenseSummary, ItemInput, PurchaseVoucher, StockItem, Vendor, VendorInput, VoucherInput, VoucherSummary } from './types'

/** Sum of every expense matching the last list request (not only the page shown). */
export const expenseTotal = ref<string | null>(null)
/** Item categories in use, from the last item list request. */
export const itemCategories = ref<string[]>([])

/** Places items are kept in, from the last item list request. */
export const itemLocations = ref<string[]>([])

export async function listExpenses(params: ListParams): Promise<Paginated<Expense>> {
  const { data } = await http.get<Paginated<Expense> & { total_amount: string }>('/expenses', { params: listQuery({ ...params }) })
  expenseTotal.value = data.total_amount
  return data
}

export async function getExpenseSummary(params: { from: string; to: string; type?: string; search?: string }): Promise<ExpenseSummary> {
  const { data } = await http.get<ApiResource<ExpenseSummary>>('/expenses/summary', { params: listQuery(params) })
  return data.data
}

export async function saveExpense(id: number | null, payload: ExpenseInput): Promise<Expense> {
  const { data } = id ? await http.put<ApiResource<Expense>>(`/expenses/${id}`, payload) : await http.post<ApiResource<Expense>>('/expenses', payload)
  return data.data
}

export async function listVendors(params: ListParams): Promise<Paginated<Vendor>> {
  const { data } = await http.get<Paginated<Vendor>>('/vendors', { params: listQuery({ ...params }) })
  return data
}

export async function saveVendor(id: number | null, payload: VendorInput): Promise<Vendor> {
  const { data } = id ? await http.put<ApiResource<Vendor>>(`/vendors/${id}`, payload) : await http.post<ApiResource<Vendor>>('/vendors', payload)
  return data.data
}

export async function listItems(params: ListParams): Promise<Paginated<StockItem>> {
  const { data } = await http.get<Paginated<StockItem> & { categories: string[]; locations: string[] }>('/items', { params: listQuery({ ...params }) })
  itemCategories.value = data.categories
  itemLocations.value = data.locations
  return data
}

export async function saveItem(id: number | null, payload: ItemInput): Promise<StockItem> {
  const { data } = id ? await http.put<ApiResource<StockItem>>(`/items/${id}`, payload) : await http.post<ApiResource<StockItem>>('/items', payload)
  return data.data
}

export async function listVouchers(params: ListParams): Promise<Paginated<VoucherSummary>> {
  const { data } = await http.get<Paginated<VoucherSummary>>('/vouchers', { params: listQuery({ ...params }) })
  return data
}

export async function getVoucher(id: number): Promise<PurchaseVoucher> {
  const { data } = await http.get<ApiResource<PurchaseVoucher>>(`/vouchers/${id}`)
  return data.data
}

export async function saveVoucher(id: number | null, payload: VoucherInput): Promise<PurchaseVoucher> {
  const { data } = id ? await http.put<ApiResource<PurchaseVoucher>>(`/vouchers/${id}`, payload) : await http.post<ApiResource<PurchaseVoucher>>('/vouchers', payload)
  return data.data
}

/** Every vendor or item for a picker (the lists are short; 100 at most). */
/** Every row by name, for a choice list. The server gives at most 100 at a time. */
async function everyRow<T>(list: (params: ListParams) => Promise<Paginated<T>>): Promise<T[]> {
  const page = (number: number) => list({ per_page: 100, sort: 'name', page: number })
  const first = await page(1)
  const rest = await Promise.all(Array.from({ length: first.meta.last_page - 1 }, (_, index) => page(index + 2)))
  return [first, ...rest].flatMap((result) => result.data)
}
export const allVendors = (): Promise<Vendor[]> => everyRow(listVendors)
export const allItems = (): Promise<StockItem[]> => everyRow(listItems)
