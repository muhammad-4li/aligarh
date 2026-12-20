import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from 'reka-ui'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import StudentFeeDialog from '../components/StudentFeeDialog.vue'
import InvoiceEditPage from '../pages/InvoiceEditPage.vue'
import type { FeeInvoice, StudentFee } from '../types'

const invoice: FeeInvoice = {
  id: 2, student: { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', class: { id: 1, name: 'Class 1' } }, months: ['2025-05'],
  issued_on: '2025-05-01', due_date: '2025-05-10', net: '3000.00', late_fee: '200.00', paid: '0.00', paid_on: null, status: 'overdue',
  lines: [{ name: 'Tuition Fee', amount: '3000.00' }], total: '3000.00', arrears: '0.00', discount: '0.00', payable_after_due: '3200.00', method: null, can_remove_payment: false,
}

async function setup(permissions: string[]) {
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
    routes: [{ path: '/fees', name: 'fees', component: stub }, { path: '/fees/invoices/:id', name: 'invoice', component: stub }, { path: '/fees/invoices/:id/edit', name: 'invoice-edit', component: stub }],
  })
  await router.push('/fees/invoices/2/edit')
  return router
}

function typeInto(input: HTMLInputElement, value: string): void {
  input.value = value
  input.dispatchEvent(new Event('input'))
}

describe('Changing fees', () => {
  it('saves an edited invoice with the total of its lines', async () => {
    vi.spyOn(api, 'getInvoice').mockResolvedValue(invoice)
    const update = vi.spyOn(api, 'updateInvoice').mockResolvedValue({ ...invoice, net: '3300.00' })
    const router = await setup(['fee.index', 'fee.edit.invoice.post'])
    const wrapper = mount(InvoiceEditPage, { props: { id: 2 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    const save = () => wrapper.findAll('button').find((button) => button.text().includes('Save invoice'))!
    expect(save().attributes('disabled')).toBeDefined()

    await wrapper.findAll('button').find((button) => button.text().includes('Add a line'))!.trigger('click')
    const names = wrapper.findAll<HTMLInputElement>('input[aria-label^="Name of line"]')
    await names[1]!.setValue('Transport')
    typeInto(wrapper.find<HTMLInputElement>('input[aria-label="Amount of Transport"]').element, '500')
    typeInto(wrapper.find<HTMLInputElement>('#edit-discount').element, '200')
    await flushPromises()
    expect(wrapper.text()).toContain('3,500')
    expect(wrapper.text()).toContain('3,300')

    await save().trigger('click')
    await flushPromises()
    expect(update).toHaveBeenCalledWith(2, {
      issue_date: '2025-05-01', due_date: '2025-05-10', months: ['2025-05'],
      lines: [{ name: 'Tuition Fee', amount: 3000 }, { name: 'Transport', amount: 500 }], discount: 200, late_fee: 200,
    })
    expect(router.currentRoute.value.fullPath).toBe('/fees/invoices/2')
    wrapper.unmount()
  })

  it('refuses a discount above the total', async () => {
    vi.spyOn(api, 'getInvoice').mockResolvedValue(invoice)
    const router = await setup(['fee.index', 'fee.edit.invoice.post'])
    const wrapper = mount(InvoiceEditPage, { props: { id: 2 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    typeInto(wrapper.find<HTMLInputElement>('#edit-discount').element, '5000')
    await flushPromises()
    expect(wrapper.text()).toContain('The discount cannot be more than the total.')
    wrapper.unmount()
  })

  it("saves a student's monthly fee with its other fees", async () => {
    const fee: StudentFee = { student: { id: 1, name: 'Ali Tariq' }, tuition_fee: '3000.00', late_fee: '200.00', discount: '0.00', total: '3000.00', net: '3000.00', additional_fees: [{ id: 4, name: 'Transport', amount: '800.00', one_time: false, active: true }] }
    vi.spyOn(api, 'getStudentFee').mockResolvedValue(fee)
    const saveFee = vi.spyOn(api, 'saveStudentFee').mockResolvedValue(fee)
    await setup(['fee.update'])
    const wrapper = mount({ components: { StudentFeeDialog, TooltipProvider }, template: '<TooltipProvider><StudentFeeDialog :open="true" :student-id="1" student-name="Ali Tariq" /></TooltipProvider>' }, { attachTo: document.body })
    await flushPromises()

    expect(document.body.textContent).toContain('3,800')
    const discount = [...document.querySelectorAll<HTMLInputElement>('input')].find((input) => input.id.includes('discount'))!
    typeInto(discount, '300')
    await flushPromises()
    expect(document.body.textContent).toContain('3,500')
    ;[...document.querySelectorAll('button')].find((button) => button.textContent?.includes('Save'))!.click()
    await flushPromises()
    expect(saveFee).toHaveBeenCalledWith(1, {
      tuition_fee: 3000, late_fee: 200, discount: 300,
      additional_fees: [{ id: 4, name: 'Transport', amount: 800, one_time: false, active: true }],
    })
    wrapper.unmount()
  })
})
