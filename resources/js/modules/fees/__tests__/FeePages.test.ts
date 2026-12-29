import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import InvoicePage from '../pages/InvoicePage.vue'
import InvoicesPage from '../pages/InvoicesPage.vue'
import type { FeeInvoice } from '../types'

const invoice: FeeInvoice = {
  id: 2, student: { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', class: { id: 1, name: 'Class 1' } }, months: ['2025-05'],
  issued_on: '2025-05-01', due_date: '2025-05-10', net: '3000.00', late_fee: '200.00', paid: '0.00', paid_on: null, status: 'overdue',
  lines: [{ name: 'Tuition Fee', amount: '3000.00' }], total: '3000.00', arrears: '0.00', discount: '0.00', payable_after_due: '3200.00', method: null, can_remove_payment: false,
}

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [] } } as never)
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/fees', name: 'fees', component: stub }, { path: '/fees/invoices/:id', name: 'invoice', component: stub }, { path: '/students/:id', name: 'student', component: stub }, { path: '/fees/collect', name: 'fees-collect', component: stub }, { path: '/fees/classes', name: 'class-fees', component: stub }],
  })
  await router.push(path)
  return router
}

describe('Fee pages', () => {
  it('lists invoices with status and months', async () => {
    vi.spyOn(api, 'listInvoices').mockResolvedValue({
      data: [invoice], links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' },
    })
    const router = await setup(['fee.index'], '/fees')
    const wrapper = mount(InvoicesPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(wrapper.text()).toContain('#2')
    expect(wrapper.text()).toContain('Overdue')
    expect(wrapper.text()).toContain('May 2025')
    expect(wrapper.text()).toContain('GR-101 · Class 1')
  })

  it('records a payment with the late fee after the due date', async () => {
    vi.spyOn(api, 'getInvoice').mockResolvedValue(invoice)
    const pay = vi.spyOn(api, 'payInvoice').mockResolvedValue({ ...invoice, paid: '3200.00', status: 'paid', paid_on: '2025-10-20', method: 'Cash' })
    const router = await setup(['fee.index', 'fee.collect.store', 'fee.chalan.print'], '/fees/invoices/2')
    const wrapper = mount(InvoicePage, { props: { id: 2 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('Payable by 10 May 2025')
    expect(wrapper.find('a[href="/print/fees/chalan/2"]').exists()).toBe(true)
    await wrapper.findAll('button').find((button) => button.text().includes('Record payment'))!.trigger('click')
    await flushPromises()
    const amount = document.querySelector<HTMLInputElement>('#payment-form input.text-right')!
    expect(amount.value.replace(/,/g, '')).toBe('3200')
    expect(document.body.textContent).toContain('late fee')
    document.querySelector<HTMLFormElement>('#payment-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await vi.waitFor(() => expect(pay).toHaveBeenCalled())
    expect(pay.mock.calls[0]![1]).toMatchObject({ amount: 3200, method: 'Cash' })
    await flushPromises()
    expect(wrapper.text()).toContain('Paid')
    wrapper.unmount()
  })
})
