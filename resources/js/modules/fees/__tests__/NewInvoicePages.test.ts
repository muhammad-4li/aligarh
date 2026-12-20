import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import BulkInvoicesPage from '../pages/BulkInvoicesPage.vue'
import NewInvoicePage from '../pages/NewInvoicePage.vue'
import type { NewInvoicePreview } from '../types'

const preview: NewInvoicePreview = {
  student: { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', class: { id: 1, name: 'Class 1' } },
  blocked: null,
  last_invoice: { id: 2, due_date: '2025-05-10' },
  months: [{ month: '2025-10', invoice_id: null }, { month: '2025-11', invoice_id: null }, { month: '2025-05', invoice_id: 2 }],
  monthly: { tuition: '3000.00', discount: '0.00' },
  amounts: { tuition: '3000.00', others: [{ name: 'Admission', amount: '1000.00', onetime: true }], total: '4000.00', discount: '0.00', arrears: '3000.00', net: '7000.00', late_fee: '200.00' },
}

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never
    return { data: { data: [] } } as never
  })
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/fees', name: 'fees', component: stub }, { path: '/fees/new', name: 'invoice-new', component: stub }, { path: '/fees/invoices/:id', name: 'invoice', component: stub }],
  })
  await router.push(path)
  return router
}

describe('Making invoices', () => {
  it('shows what one invoice comes to and makes it', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    const previewSpy = vi.spyOn(api, 'previewInvoice').mockResolvedValue(preview)
    const create = vi.spyOn(api, 'createInvoice').mockResolvedValue({ id: 9, net: '7000.00' } as never)
    const router = await setup(['fee.index', 'fee.create'], '/fees/new?student=1')
    const wrapper = mount(NewInvoicePage, { global: { plugins: [router, createHead()] } })
    await vi.advanceTimersByTimeAsync(300)
    await flushPromises()

    expect(previewSpy).toHaveBeenCalledWith(1, [], {})
    expect(wrapper.text()).toContain('Arrears from invoice #2')
    expect(wrapper.text()).toContain('Admission (once)')
    expect(wrapper.find('button[title="On invoice #2"]').attributes('disabled')).toBeDefined()

    await wrapper.findAll('button[aria-pressed]').find((button) => button.text() === 'Oct')!.trigger('click')
    await vi.advanceTimersByTimeAsync(300)
    await flushPromises()
    expect(previewSpy).toHaveBeenLastCalledWith(1, ['2025-10'], {})

    await wrapper.findAll('button').find((button) => button.text().includes('Make invoice'))!.trigger('click')
    await flushPromises()
    expect(create.mock.calls[0]![1]).toMatchObject({ months: ['2025-10'] })
    expect(router.currentRoute.value.fullPath).toBe('/fees/invoices/9')
    vi.useRealTimers()
  })

  it('offers the session months for a class and lists who was skipped', async () => {
    const bulk = vi.spyOn(api, 'createBulkInvoices').mockResolvedValue({
      made: [{ id: 10, student: { id: 3, name: 'Hamza Hussain' }, net: '3000.00' }],
      skipped: [{ student: { id: 1, name: 'Ali Tariq' }, reason: 'Already invoiced: Nov 2025.' }],
    })
    const router = await setup(['fee.bulk.create.invoice'], '/fees/bulk')
    const wrapper = mount(BulkInvoicesPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).not.toContain('A family')
    const months = wrapper.findAll('button[aria-pressed]')
    expect(months).toHaveLength(12)
    expect(wrapper.text()).toContain('Choose a class.')
    expect(bulk).not.toHaveBeenCalled()
  })
})
