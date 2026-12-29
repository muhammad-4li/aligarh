import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import type { Component } from 'vue'
import EnquiryActions from '@/modules/enquiries/components/EnquiryActions.vue'
import GuardianActions from '@/modules/guardians/components/GuardianActions.vue'
import StaffActions from '@/modules/staff/components/StaffActions.vue'
import { useAuthStore } from '@/stores/auth'
import InvoicesCard from '../components/InvoicesCard.vue'
import StudentActions from '../components/StudentActions.vue'
import type { StudentInvoice } from '../types'

function signIn(permissions: string[]): void {
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
}
beforeEach(() => setActivePinia(createPinia()))

describe('row menus', () => {
  const shows = (menu: Component, props: Record<string, unknown>) => mount(menu, { props }).find('button').exists()
  const menus: Array<[string, Component, Record<string, unknown>, string]> = [
    ['student', StudentActions, { student: { id: 1, name: 'Ali', guardian: null } }, 'students.profile'],
    ['guardian', GuardianActions, { guardian: { id: 1, name: 'Ali', children: 0, children_studying: 0 } }, 'guardian.profile'],
    ['staff', StaffActions, { person: { id: 1, name: 'Ali' }, kind: 'teacher' }, 'teacher.profile'],
    ['enquiry', EnquiryActions, { enquiry: { id: 1, name: 'Ali', student: { id: 2, name: 'Ali' } } }, 'visitors.profile'],
  ]

  it.each(menus)('shows the %s menu only when it has something to offer', (_, menu, props, permission) => {
    signIn([])
    expect(shows(menu, props)).toBe(false)
    signIn([permission])
    expect(shows(menu, props)).toBe(true)
  })

  it('offers a guardian without children no fee links, until a child is there', async () => {
    signIn(['fee.index', 'fee.group.chalan.print'])
    const wrapper = mount(GuardianActions, { props: { guardian: { id: 1, name: 'Ali', children: 0, children_studying: 0 } as never } })
    expect(wrapper.find('button').exists()).toBe(false)
    await wrapper.setProps({ guardian: { id: 1, name: 'Ali', children: 1, children_studying: 1 } as never })
    expect(wrapper.find('button').exists()).toBe(true)
  })
})

describe('InvoicesCard', () => {
  it('has a receipt only for an invoice that was paid', async () => {
    signIn(['fee.chalan.print', 'fee.invoice.print'])
    const invoice: StudentInvoice = { id: 1, month: null, months: ['2025-05'], issued_on: null, due_date: null, total: '100.00', discount: '0.00', net: '100.00', paid: '0.00', balance: '100.00', status: 'unpaid', paid_on: null }
    const wrapper = mount(InvoicesCard, { props: { load: async () => [invoice, { ...invoice, id: 2, paid: '100.00', status: 'paid' as const }] } })
    await flushPromises()
    const rows = wrapper.findAll('tbody tr').map((row) => row.findAll('a').map((link) => link.text()))
    expect(rows).toEqual([['Fee Voucher'], ['Fee Voucher', 'Receipt']])
  })
})
