import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import PromotionsPage from '../pages/PromotionsPage.vue'
import SeatsPage from '../pages/SeatsPage.vue'

async function setup(permissions: string[]) {
  setActivePinia(createPinia())
  const sessions = [{ id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, { id: 2, title: '2026-2027', start: '2026-04-01', end: '2027-03-31' }]
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: sessions[0]!, academic_sessions: sessions, permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [
      { id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [{ id: 1, name: 'A', gr_part: 'A' }] },
      { id: 2, name: 'Class 2', gr_prefix: 'C2', sections: [{ id: 2, name: 'A', gr_part: 'A' }, { id: 3, name: 'B', gr_part: 'B' }] },
    ] } } as never
    return { data: { data: [] } } as never
  })
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<p />' } }] })
  await router.push('/')
  return router
}

describe('Promotions and seats', () => {
  it('moves the ticked students up to the next class after asking', async () => {
    const list = vi.spyOn(api, 'listPromotionStudents').mockResolvedValue([
      { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', father_name: null, section: { id: 1, name: 'A' }, moved: false },
      { id: 3, name: 'Hamza Hussain', gr_no: 'GR-103', father_name: null, section: { id: 1, name: 'A' }, moved: true },
    ])
    const promote = vi.spyOn(api, 'promoteStudents').mockResolvedValue({ moved: 1 })
    const router = await setup(['student-migrations.index', 'student-migrations.create'])
    const wrapper = mount(PromotionsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    const select = wrapper.findAllComponents({ name: 'Select' }).find((item) => item.props('id') === 'promote-from-class')!
    select.vm.$emit('update:modelValue', 1)
    await flushPromises()

    expect(list).toHaveBeenCalledWith({ from_session: 1, from_class: 1, to_session: 2 })
    expect(wrapper.text()).toContain('Already moved')
    await wrapper.findAll('button').find((button) => button.text().includes('Move 1 student'))!.trigger('click')
    expect(confirmState.title).toBe('Move 1 student into 2026-2027?')
    settleConfirm(true)
    await flushPromises()
    expect(promote).toHaveBeenCalledWith({ from_session: 1, to_session: 2, from_class: 1, moves: [{ student_id: 1, section_id: 2 }] })
    wrapper.unmount()
  })

  it('shows seats with the totals', async () => {
    const counts = { before: 0, admitted: 2, left: 0, now: 2 }
    vi.spyOn(api, 'getSeatsReport').mockResolvedValue({ session: { id: 1, title: '2025-2026' }, rows: [
      { class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A', nick_name: 'Class 1 A' }, capacity: 30, regular: counts, discounted: { ...counts, admitted: 0, now: 0 }, studying: 2, vacant: 28 },
      { class: { id: 2, name: 'Class 2' }, section: { id: 2, name: 'A', nick_name: 'Class 2 A' }, capacity: 1, regular: counts, discounted: { ...counts, admitted: 0, now: 0 }, studying: 2, vacant: -1 },
    ] })
    const router = await setup(['seatsreport'])
    const wrapper = mount(SeatsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('Session 2025-2026')
    expect(wrapper.findAll('tfoot th, tfoot td').map((cell) => cell.text())).toEqual(['Total', '31', '0', '4', '0', '4', '0', '0', '0', '0', '4', '27'])
    expect(wrapper.find('a[href="/print/seats-report"]').exists()).toBe(true)
    wrapper.unmount()
  })
})
