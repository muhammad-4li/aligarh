import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import GuardianListPage from '../pages/GuardianListPage.vue'
import GuardianProfilePage from '../pages/GuardianProfilePage.vue'
import type { Guardian } from '../types'

const tariq: Guardian = {
  id: 1, name: 'Tariq Mehmood', phone: '03000000000', email: null, address: 'Karachi', profession: 'Teacher', income: '85000.00',
  monthly_fee_total: '5500.00',
  children: [
    { id: 1, name: 'Ali Tariq', gr_no: 'C1A-1', relation: 'Father', gender: 'Male', class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' }, active: true, photo_url: null, monthly_fee: '2500.00' },
    { id: 2, name: 'Sara Tariq', gr_no: 'C2A-2', relation: 'Father', gender: 'Female', class: { id: 2, name: 'Class 2' }, section: { id: 2, name: 'A' }, active: true, photo_url: null, monthly_fee: '3000.00' },
  ],
}

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/guardians', name: 'guardians', component: GuardianListPage },
      { path: '/guardians/:id', name: 'guardian', component: stub },
      { path: '/students/new', name: 'student-new', component: stub },
      { path: '/students/:id', name: 'student', component: stub },
    ],
  })
  await router.push(path)
  return router
}

describe('Guardian pages', () => {
  it('lists guardians with their children studying', async () => {
    vi.spyOn(api, 'listGuardians').mockResolvedValue({
      data: [{ id: 1, name: 'Tariq Mehmood', phone: '03000000000', email: null, address: null, profession: 'Teacher', children_studying: 2, children: 2 }],
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1 },
    } as never)
    const router = await setup(['guardian.index', 'guardian.profile', 'guardian.add'], '/guardians')
    const wrapper = mount(GuardianListPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('Tariq Mehmood')
    expect(wrapper.text()).toContain('2 studying')
    expect(wrapper.text()).toContain('Add a guardian')
    expect(wrapper.find('a[href="/guardians/1"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('shows guardians as cards with their children and one-tap contact', async () => {
    localStorage.setItem('aligarh-guardians-layout', 'cards')
    vi.spyOn(api, 'listGuardians').mockResolvedValue({
      data: [{
        id: 1, name: 'Tariq Mehmood', phone: '03001234567', email: 'tariq@example.com', address: 'Gulshan, Karachi', profession: 'Engineer', children_studying: 1, children: 2,
        studying: [{ id: 7, name: 'Sara Tariq', class: 'Class 2 A', photo_url: null }],
      }],
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1 },
    } as never)
    const router = await setup(['guardian.index', 'guardian.profile', 'students.profile'], '/guardians')
    const wrapper = mount(GuardianListPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('0300-1234567')
    expect(text).toContain('Sara Tariq')
    expect(text).toContain('Class 2 A')
    expect(text).toContain('1 left')
    expect(wrapper.find('a[href="tel:03001234567"]').exists()).toBe(true)
    expect(wrapper.find('a[href="https://wa.me/923001234567"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/students/7"]').exists()).toBe(true)
    wrapper.unmount()
    localStorage.removeItem('aligarh-guardians-layout')
  })

  it('shows children, the family fee total and the admit link', async () => {
    vi.spyOn(api, 'getGuardian').mockResolvedValue(tariq)
    vi.spyOn(api, 'listGuardianInvoices').mockResolvedValue([])
    const router = await setup(['guardian.profile', 'students.profile', 'students.add', 'fee.index'], '/guardians/1')
    const wrapper = mount(GuardianProfilePage, { props: { id: 1 }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('2 studying')
    expect(text).toContain('Sara Tariq')
    expect(text).toContain('Family total each month')
    expect(text).toContain('Rs 5,500')
    expect(text).toContain('Rs 85,000')
    expect(wrapper.find('a[href="/students/new?guardian=1"]').exists()).toBe(true)
    expect(text).not.toContain('Edit')
  })
})
