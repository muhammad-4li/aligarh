import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import type { Paginated } from '@/types/api'
import * as api from '../api'
import StudentListPage from '../pages/StudentListPage.vue'
import type { StudentListItem } from '../types'

const ali: StudentListItem = {
  id: 1, name: 'Ali Tariq', father_name: 'Tariq', gr_no: 'GR-101', gender: 'Male', phone: '03001234567',
  class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' }, guardian: { id: 1, name: 'Tariq' },
  date_of_admission: '2025-04-01', active: true, photo_url: null, monthly_fee: '3000.00', fee_status: 'unpaid',
}

function page(rows: StudentListItem[]): Paginated<StudentListItem> {
  return {
    data: rows,
    links: { first: null, last: null, prev: null, next: null },
    meta: { current_page: 1, from: 1, last_page: 1, per_page: 25, to: rows.length, total: rows.length, path: '' },
  }
}

async function mountPage(permissions: string[], address = '/students') {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' },
    academic_sessions: [],
    permissions,
  }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/students', component: StudentListPage }, { path: '/students/:id', name: 'student', component: { template: '<p />' } }, { path: '/students/class-details', name: 'class-details', component: { template: '<p />' } }, { path: '/students/import', name: 'import-students', component: { template: '<p />' } }, { path: '/students/new', name: 'student-new', component: { template: '<p />' } }] })
  await router.push(address)
  const wrapper = mount(StudentListPage, { global: { plugins: [router] }, attachTo: document.body })
  await flushPromises()
  return wrapper
}

describe('StudentListPage', () => {
  beforeEach(() => {
    vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [{ id: 1, name: 'Class 1', sections: [{ id: 1, name: 'A' }] }] } })
  })

  it('lists students with their class, section and fee status', async () => {
    vi.spyOn(api, 'listStudents').mockResolvedValue(page([ali]))
    const wrapper = await mountPage(['students.index', 'students.profile', 'fee.index'])

    const text = wrapper.text()
    expect(text).toContain('Ali Tariq')
    expect(text).toContain('Class 1 · A')
    expect(text).toContain('Unpaid')
    expect(text).toContain('1 studying in session 2025-2026')
    expect(wrapper.find('a[href="/students/1"]').exists()).toBe(true)
  })

  it('leaves out fees, cards and admitting when the role lacks them', async () => {
    vi.spyOn(api, 'listStudents').mockResolvedValue(page([ali]))
    const wrapper = await mountPage(['students.index'])

    const text = wrapper.text()
    expect(text).not.toContain('Unpaid')
    expect(text).not.toContain('Admit a student')
    expect(wrapper.find('[aria-label="Show as cards"]').exists()).toBe(false)
    expect(wrapper.find('a[href="/students/1"]').exists()).toBe(false)
  })

  it('keeps less used filters behind "More filters", and shows and removes them as tags', async () => {
    const list = vi.spyOn(api, 'listStudents').mockResolvedValue(page([ali]))
    const wrapper = await mountPage(['students.index', 'fee.index'], '/students?filter.gender=Female&filter.age_from=6&filter.discount=1')
    expect(wrapper.find('ul[aria-label="More filters that are on"]').text()).toMatch(/Girls.*Age: from 6.*With discount/)

    await wrapper.get('button[aria-label="Remove filter Age: from 6"]').trigger('click')
    await flushPromises()
    expect(list.mock.lastCall![0].filter).toMatchObject({ active: '1', gender: 'Female', discount: '1', age_from: undefined })

    await wrapper.findAll('button').find((item) => item.text().includes('More filters'))!.trigger('click')
    await flushPromises()
    const panel = document.querySelector('[role="group"][aria-label="More filters"]')!
    ;[...panel.querySelectorAll<HTMLButtonElement>('[role="radio"]')].find((item) => item.textContent?.trim() === 'No phone')!.click()
    await flushPromises()
    expect(list.mock.lastCall![0].filter).toMatchObject({ missing: 'phone', gender: 'Female' })
    wrapper.unmount()
  })

  it('leaves the fee filters out for a role that cannot see fees', async () => {
    vi.spyOn(api, 'listStudents').mockResolvedValue(page([ali]))
    const wrapper = await mountPage(['students.index'], '/students?filter.discount=1')
    expect(wrapper.text()).not.toContain('With discount')
    await wrapper.findAll('button').find((item) => item.text().includes('More filters'))!.trigger('click')
    await flushPromises()
    const panel = document.querySelector('[role="group"][aria-label="More filters"]')!.textContent
    expect(panel).toContain('Missing details')
    expect(panel).not.toContain('Monthly discount')
    wrapper.unmount()
  })

  it('asks the server for studying students sorted by name', async () => {
    const list = vi.spyOn(api, 'listStudents').mockResolvedValue(page([]))
    await mountPage(['students.index'])

    expect(list).toHaveBeenCalledWith(expect.objectContaining({ sort: 'name', filter: { active: '1' } }))
  })
})
