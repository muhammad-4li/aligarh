import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { ApiError } from '@/lib/errors'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import CollectionPage from '../pages/CollectionPage.vue'
import type { InvoiceToCollect } from '../types'

const today = dayjs().format('YYYY-MM-DD')
const invoice = (id: number, name: string, net = '3000.00', due = '2025-05-10'): InvoiceToCollect => ({
  id, student: { id, name, gr_no: `GR-${id}`, class: { id: 1, name: 'Class 1' } }, months: ['2025-05'], due_date: due, net, late_fee: '200.00',
})
const known = [invoice(12, 'Ali Tariq'), invoice(14, 'Hamza Hussain', '2000.00', '2999-01-01')]

async function open() {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions: ['fee.collect.store', 'fee.invoice.print'],
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [] } } as never)
  const find = vi.spyOn(api, 'getInvoicesToCollect').mockImplementation(async ({ ids }) => ({
    invoices: known.filter((item) => !ids || ids.includes(item.id)),
    refused: (ids ?? []).filter((id) => !known.some((item) => item.id === id)).map((id) => ({ id, reason: `There is no invoice #${id}.` })),
  }))
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: CollectionPage }, { path: '/fees', name: 'fees', component: { template: '<p />' } }] })
  await router.push('/')
  const wrapper = mount(RouterView, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  const scan = async (number: string) => {
    await wrapper.get('#collect-scan').setValue(number)
    await wrapper.get('form').trigger('submit')
    await flushPromises()
  }
  const cell = (key: string) => wrapper.get<HTMLInputElement>(`[data-cell="${key}"]`)
  const type = async (key: string, text: string) => {
    await cell(key).setValue(text)
    await cell(key).trigger('blur')
  }
  const record = async () => {
    await wrapper.findAll('button').find((item) => item.text().includes('Record payments'))!.trigger('click')
    await flushPromises()
  }
  return { wrapper, find, scan, cell, type, record }
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})

describe('Fee collection sheet', () => {
  it('adds scanned vouchers with the full amount, and says why one cannot be added', async () => {
    const { wrapper, scan, cell } = await open()
    await scan('12')
    // Past its due date, so with the late fee.
    expect(cell('12|amount').element.value).toBe('3200')
    await scan('14')
    expect(cell('14|amount').element.value).toBe('2000')
    expect(wrapper.text()).toContain('2 payments, Rs 5,200 in cash')
    await scan('99')
    expect(wrapper.text()).toContain('There is no invoice #99.')
    await scan('hello')
    expect(wrapper.text()).toContain('is not an invoice number')
    wrapper.unmount()
  })

  it('records the payments after a question, with the sheet\'s day and method unless a row has its own', async () => {
    const pay = vi.spyOn(api, 'recordPayments').mockResolvedValue({ count: 2, total: '4500.00' })
    const { wrapper, scan, type, record } = await open()
    await scan('12')
    await scan('14')
    await type('14|amount', '1,500')
    await type('14|paid_on', '03/09/2025')
    await wrapper.get('[data-cell="14|method"]').setValue('Chalan')
    expect(wrapper.text()).toContain('2 payments, Rs 4,700 (cash Rs 3,200, bank Rs 1,500)')

    await record()
    expect(confirmState.title).toContain('Record 2 payments, Rs 4,700')
    settleConfirm(true)
    await flushPromises()
    expect(pay.mock.lastCall![0]).toEqual(expect.arrayContaining([
      { id: 12, amount: 3200, paid_on: today, method: 'Cash' },
      { id: 14, amount: 1500, paid_on: '2025-09-03', method: 'Chalan' },
    ]))
    expect(wrapper.find('[data-cell]').exists()).toBe(false)
    expect(wrapper.text()).toContain('Recorded now: Rs 4,700')
    expect(wrapper.find('a[href="/print/fees/invoice/12"]').exists()).toBe(true)
    wrapper.unmount()
    expect(localStorage).toHaveLength(0)
  })

  it('stops an amount above what is payable, and shows what the server refuses', async () => {
    const pay = vi.spyOn(api, 'recordPayments').mockRejectedValue(new ApiError('x', 422, { '12|amount': 'Invoice #12 is already paid.' }))
    pay.mockClear()
    const { wrapper, scan, type, record } = await open()
    await scan('12')
    await type('12|amount', '3201')
    expect(wrapper.text()).toContain('Up to 3,200')
    await record()
    expect(pay).not.toHaveBeenCalled()

    await type('12|amount', 'f')
    await record()
    settleConfirm(true)
    await flushPromises()
    expect(wrapper.text()).toContain('Invoice #12 is already paid.')
    // Clearing the amount leaves the row out.
    await type('12|amount', '')
    expect(wrapper.text()).not.toContain('is already paid')
    expect(wrapper.text()).toContain('No amounts entered yet')
    wrapper.unmount()
  })

  it('takes a list pasted from Excel, and brings entries back after leaving', async () => {
    const first = await open()
    const event = new Event('paste', { bubbles: true, cancelable: true })
    Object.assign(event, { clipboardData: { getData: () => '12\t1000\r\n14\r\n' } })
    first.wrapper.get('#collect-scan').element.dispatchEvent(event)
    await flushPromises()
    expect(first.cell('12|amount').element.value).toBe('1000')
    expect(first.cell('14|amount').element.value).toBe('2000')
    first.wrapper.unmount()

    const { wrapper, find, cell } = await open()
    expect(find).toHaveBeenCalledWith({ ids: [12, 14] })
    expect(cell('12|amount').element.value).toBe('1000')
    expect(wrapper.text()).toContain('Your entries from before are back')
    wrapper.unmount()
  })
})
