import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import FeeReportsPage from '../pages/FeeReportsPage.vue'
import FeeScenarioPage from '../pages/FeeScenarioPage.vue'
import InvoicesPage from '../pages/InvoicesPage.vue'
import type { FeeInvoiceSummary, FeeScenario } from '../types'

const scenario: FeeScenario = {
  tuition_fee: 3000, late_fee: 200, total: 3500, studying: 4,
  additional_fees: [{ name: 'Transport', amount: 500, one_time: false, active: true }],
}

const unpaid: FeeInvoiceSummary = {
  id: 9, student: { id: 7, name: 'Sara Tariq', gr_no: 'C1-7', class: { id: 1, name: 'Class 1' } }, months: ['2025-05'], issued_on: '2025-05-01', due_date: '2025-05-10',
  net: '3500.00', late_fee: '200.00', paid: '0.00', paid_on: null, status: 'unpaid',
}

async function setup(permissions: string[], path = '/', invoices = [unpaid]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never
    if (url === '/invoices') return { data: { data: invoices, meta: { current_page: 1, last_page: 1, per_page: 25, total: invoices.length, from: null, to: null, path: '' } } } as never
    return { data: { data: [] } } as never
  })
  const stub = { template: '<p />' }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: stub }, { path: '/fees', name: 'fees', component: stub }, { path: '/fees/new', name: 'invoice-new', component: stub }, { path: '/fees/bulk', name: 'invoices-bulk', component: stub }, { path: '/fees/invoices/:id', name: 'invoice', component: stub }] })
  await router.push(path)
  return router
}

function typeInto(input: HTMLInputElement, value: string): void {
  input.value = value
  input.dispatchEvent(new Event('input'))
}

describe('Fee setup', () => {
  it('saves the default fees for new students', async () => {
    vi.spyOn(api, 'getFeeScenario').mockResolvedValue(scenario)
    const save = vi.spyOn(api, 'saveFeeScenario').mockResolvedValue({ scenario: { ...scenario, tuition_fee: 3500, total: 4000 }, studentsUpdated: null })
    const router = await setup(['fee-scenario.index', 'fee-scenario.update.scenario'])
    const wrapper = mount(FeeScenarioPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('3,500')
    typeInto(wrapper.find<HTMLInputElement>('#scenario-tuition').element, '3500')
    await flushPromises()
    expect(wrapper.text()).toContain('4,000')
    await wrapper.findAll('button').find((button) => button.text().includes('Save for new students'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith({ apply_to: 'new', tuition_fee: 3500, late_fee: 200, additional_fees: [{ name: 'Transport', amount: 500, one_time: false, active: true }] })
    wrapper.unmount()
  })

  it('asks before giving the fees to every studying student', async () => {
    vi.spyOn(api, 'getFeeScenario').mockResolvedValue(scenario)
    const save = vi.spyOn(api, 'saveFeeScenario').mockResolvedValue({ scenario, studentsUpdated: 4 })
    const router = await setup(['fee-scenario.index', 'fee-scenario.update.scenario'])
    const wrapper = mount(FeeScenarioPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    await wrapper.findAll('button').find((button) => button.text().includes('Give to all 4 students'))!.trigger('click')
    await flushPromises()
    expect(confirmState.title).toBe('Change the fees of all 4 studying students?')
    settleConfirm(false)
    await flushPromises()
    expect(save).not.toHaveBeenCalled()

    await wrapper.findAll('button').find((button) => button.text().includes('Give to all 4 students'))!.trigger('click')
    await flushPromises()
    settleConfirm(true)
    await flushPromises()
    expect(save.mock.calls[0]![0]).toMatchObject({ apply_to: 'all', tuition_fee: 3000 })
    wrapper.unmount()
  })

  it('shows the default fees without save buttons to someone who may only look', async () => {
    vi.spyOn(api, 'getFeeScenario').mockResolvedValue(scenario)
    const router = await setup(['fee-scenario.index'])
    const wrapper = mount(FeeScenarioPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.find<HTMLInputElement>('#scenario-tuition').element.disabled).toBe(true)
    expect(wrapper.text()).not.toContain('Save for new students')
    wrapper.unmount()
  })

  it('opens the reports the user may see with the chosen months', async () => {
    const open = vi.spyOn(window, 'open').mockReturnValue(null)
    const router = await setup(['fee-collection-reports.index', 'fee-collection-reports.fee.receipts.statment', 'fee-collection-reports.free.ship.students'])
    const wrapper = mount(FeeReportsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).not.toContain('Yearly collection')
    const pickMonth = async (id: string, name: string) => {
      await wrapper.find(`#${id}`).trigger('click')
      await flushPromises()
      // The panel opens on the chosen month's year; go back to the year wanted.
      for (let tries = 0; !document.querySelector(`[aria-label="${name}"]`) && tries < 5; tries++) {
        document.querySelector<HTMLButtonElement>('[aria-label="Previous year"]')!.click()
        await flushPromises()
      }
      document.querySelector<HTMLButtonElement>(`[aria-label="${name}"]`)!.click()
      await flushPromises()
    }
    await pickMonth('receipts-start', 'April 2025')
    await pickMonth('receipts-end', 'June 2025')
    await wrapper.find('button[aria-label="Open Fee receipts"]').trigger('click')
    expect(open).toHaveBeenCalledWith('/print/fees/reports/receipts?start=2025-04&end=2025-06', '_blank', 'noopener')
    await wrapper.find('button[aria-label="Open Students with a discount"]').trigger('click')
    expect(open).toHaveBeenLastCalledWith('/print/fees/reports/freeship', '_blank', 'noopener')

    await wrapper.find('#receipts-end').trigger('click')
    await flushPromises()
    expect(document.querySelector('[aria-label="March 2025"]')?.hasAttribute('disabled')).toBe(true)
    wrapper.unmount()
  })

  it("offers to print a class's invoices once a class is chosen", async () => {
    const router = await setup(['fee.index', 'fee.bulk.print.invoice'], '/fees?filter.class_id=1&filter.status=unpaid')
    const wrapper = mount(InvoicesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.find('a[href="/print/fees/invoices?class_id=1&status=unpaid"]').text()).toContain("Print Class 1's invoices")
    wrapper.unmount()
  })

  it('has nothing to print when the class has no invoices', async () => {
    const router = await setup(['fee.index', 'fee.bulk.print.invoice'], '/fees?filter.class_id=1', [])
    const wrapper = mount(InvoicesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.find('a[href^="/print/fees/invoices"]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('prints what the filters show, and names each filter that is on', async () => {
    const router = await setup(['fee.index', 'fee.bulk.print.invoice'], '/fees?filter.class_id=1&filter.month=2025-05&filter.amount_from=3000&filter.method=Chalan')
    const wrapper = mount(InvoicesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.find('a[href^="/print/fees/invoices"]').attributes('href')).toBe('/print/fees/invoices?class_id=1&month=2025-05&amount_from=3000&method=Chalan')
    const on = wrapper.find('ul[aria-label="More filters that are on"]').text()
    expect(on).toContain('Fee of May 2025')
    expect(on).toContain('Amount: from Rs 3,000')
    expect(on).toContain('Paid by: Bank')
    wrapper.unmount()
  })
})
