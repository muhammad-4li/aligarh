import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { TooltipProvider } from 'reka-ui'
import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h, type Component } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import ExpensesPage from '../pages/ExpensesPage.vue'
import ItemsPage from '../pages/ItemsPage.vue'
import VoucherFormPage from '../pages/VoucherFormPage.vue'
import type { Expense, PurchaseVoucher, StockItem, Vendor } from '../types'

const meta = { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' }
const links = { first: null, last: null, prev: null, next: null }
const vendor: Vendor = { id: 1, name: 'Karachi Stationers', contact_person: 'Bilal', email: null, phone: null, address: null, vouchers: 1 }
const marker: StockItem = { id: 1, name: 'Whiteboard marker', category: 'Stationery', qty: 8, location: null, reorder_level: 10, low: true }
const paper: StockItem = { id: 2, name: 'A4 paper', category: 'Stationery', qty: 40, location: null, reorder_level: 5, low: false }

async function setup(permissions: string[], path = '/') {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/', component: stub }, { path: '/vouchers', name: 'vouchers', component: stub }, { path: '/vouchers/:id', name: 'voucher', component: stub }, { path: '/expenses/import', name: 'import-expenses', component: stub }, { path: '/items/import', name: 'import-items', component: stub }],
  })
  await router.push(path)
  return router
}
const wrapped = (page: Component, props: Record<string, unknown> = {}) => defineComponent({ render: () => h(TooltipProvider, null, () => h(page, props)) })

describe('Finance', () => {
  it('lists expenses with their total and a summary by kind', async () => {
    const expense: Expense = { id: 1, type: 'Bills', description: 'Electricity bill', amount: '12000.00', date: '2025-10-20' }
    vi.spyOn(api, 'listExpenses').mockImplementation(async () => {
      api.expenseTotal.value = '12000.00'
      return { data: [expense], meta, links }
    })
    const summary = vi.spyOn(api, 'getExpenseSummary').mockResolvedValue({
      from: '2025-10-01', to: '2025-10-20', total: '12000.00', count: 1,
      by_type: [{ type: 'Salary', amount: '0.00', count: 0 }, { type: 'Bills', amount: '12000.00', count: 1 }, { type: 'Maintenance', amount: '0.00', count: 0 }, { type: 'Others', amount: '0.00', count: 0 }],
    })
    const save = vi.spyOn(api, 'saveExpense').mockResolvedValue({ ...expense, id: 2 })
    const router = await setup(['expense.index', 'expense.add', 'expense.summary'])
    const wrapper = mount(wrapped(ExpensesPage), { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('1 expense, Rs 12,000 in all')
    expect(summary).toHaveBeenCalled()
    expect(wrapper.text()).toContain('Electricity bill')

    await wrapper.findAll('button').find((button) => button.text().includes('Record an expense'))!.trigger('click')
    await flushPromises()
    const description = document.querySelector<HTMLTextAreaElement>('#expense-form textarea')!
    description.value = 'Water bill'
    description.dispatchEvent(new Event('input'))
    const amount = document.querySelector<HTMLInputElement>('#expense-form input.text-right')!
    amount.value = '3000'
    amount.dispatchEvent(new Event('input'))
    document.querySelector<HTMLFormElement>('#expense-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await vi.waitFor(() => expect(document.body.textContent).toContain('Choose what kind of expense it is.'))
    expect(save).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('marks items that are running low', async () => {
    vi.spyOn(api, 'listItems').mockImplementation(async () => {
      api.itemCategories.value = ['Stationery']
      return { data: [marker, paper], meta: { ...meta, total: 2 }, links }
    })
    const router = await setup(['items.index'])
    const wrapper = mount(wrapped(ItemsPage), { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('Low')
    expect(wrapper.text()).toContain('Reorder at 10')
    expect(wrapper.text()).not.toContain('Add an item')
    wrapper.unmount()
  })

  it('works out a voucher total and saves its lines', async () => {
    vi.spyOn(api, 'allVendors').mockResolvedValue([vendor])
    vi.spyOn(api, 'allItems').mockResolvedValue([marker, paper])
    const existing: PurchaseVoucher = { id: 1, voucher_no: 'V-0001', date: '2025-10-20', vendor: { id: 1, name: 'Karachi Stationers' }, amount: '2500.00', lines_count: 1, lines: [{ item: { id: 1, name: 'Whiteboard marker' }, qty: 50, rate: '50.00', amount: '2500.00' }] }
    vi.spyOn(api, 'getVoucher').mockResolvedValue(existing)
    const save = vi.spyOn(api, 'saveVoucher').mockResolvedValue(existing)
    const router = await setup(['vouchers.index', 'vouchers.edit'])
    const wrapper = mount(wrapped(VoucherFormPage, { id: 1 }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('2,500')
    const saveButton = () => wrapper.findAll('button').find((button) => button.text().includes('Save voucher'))!
    expect(saveButton().attributes('disabled')).toBeDefined()

    await wrapper.find('input[aria-label="How many on line 1"]').setValue('40')
    await flushPromises()
    expect(wrapper.text()).toContain('2,000')
    await wrapper.findAll('button').find((button) => button.text().includes('Add an item'))!.trigger('click')
    expect(wrapper.text()).toContain('Choose an item on every line.')
    await wrapper.find('button[aria-label="Remove line 2"]').trigger('click')

    await saveButton().trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(1, { vendor_id: 1, voucher_no: 'V-0001', date: '2025-10-20', lines: [{ item_id: 1, qty: 40, rate: 50 }] })
    expect(router.currentRoute.value.fullPath).toBe('/vouchers/1')
    wrapper.unmount()
  })
})
