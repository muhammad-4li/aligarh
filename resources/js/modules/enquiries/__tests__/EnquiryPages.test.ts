import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import EnquiryListPage from '../pages/EnquiryListPage.vue'
import EnquiryPage from '../pages/EnquiryPage.vue'
import type { Enquiry } from '../types'

const ayesha: Enquiry = {
  id: 7, name: 'Ayesha Khan', father_name: 'Imran Khan', gender: 'Female', class: { id: 1, name: 'Class 1' },
  phone: '03219876543', email: null, date_of_visiting: '2025-10-18', date_of_birth: '2018-03-01', place_of_birth: null,
  religion: null, address: null, last_school: 'Little Stars', seeking_class: null, remarks: 'Will bring the B-Form', student: null,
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
    routes: [
      { path: '/enquiries', name: 'enquiries', component: EnquiryListPage },
      { path: '/enquiries/:id', name: 'enquiry', component: stub },
      { path: '/students/new', name: 'student-new', component: stub },
      { path: '/students/:id', name: 'student', component: stub },
    ],
  })
  await router.push(path)
  return router
}

describe('Enquiry pages', () => {
  it('lists enquiries that are not admitted yet', async () => {
    const list = vi.spyOn(api, 'listEnquiries').mockResolvedValue({
      data: [ayesha], meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1 },
    } as never)
    const router = await setup(['visitors.index', 'visitors.profile', 'visitors.create'], '/enquiries')
    const wrapper = mount(EnquiryListPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(list.mock.calls[0]![0]).toMatchObject({ filter: { status: 'waiting' } })
    expect(wrapper.text()).toContain('Ayesha Khan')
    expect(wrapper.text()).toContain('Father: Imran Khan')
    expect(wrapper.text()).toContain('1 enquiry not admitted yet')
    expect(wrapper.text()).toContain('Record an enquiry')
  })

  it('offers to admit the child, or links to the student once admitted', async () => {
    vi.spyOn(api, 'getEnquiry').mockResolvedValueOnce(ayesha)
    let router = await setup(['visitors.profile', 'students.create.visitor'], '/enquiries/7')
    let wrapper = mount(EnquiryPage, { props: { id: 7 }, global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(wrapper.text()).toContain('Will bring the B-Form')
    expect(wrapper.find('a[href="/students/new?enquiry=7"]').exists()).toBe(true)
    wrapper.unmount()

    vi.spyOn(api, 'getEnquiry').mockResolvedValueOnce({ ...ayesha, student: { id: 9, name: 'Ayesha Khan' } })
    router = await setup(['visitors.profile', 'students.profile', 'students.add'], '/enquiries/7')
    wrapper = mount(EnquiryPage, { props: { id: 7 }, global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(wrapper.text()).toContain('was admitted from this enquiry')
    expect(wrapper.find('a[href="/students/9"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/students/new?enquiry=7"]').exists()).toBe(false)
  })
})
