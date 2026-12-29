import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { TooltipProvider } from 'reka-ui'
import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h, type Component } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import StaffFormPage from '../pages/StaffFormPage.vue'
import StaffListPage from '../pages/StaffListPage.vue'
import StaffProfilePage from '../pages/StaffProfilePage.vue'
import type { StaffMember } from '../types'

const ayesha: StaffMember = {
  id: 1, name: 'Ayesha Siddiqui', gender: 'Female', phone: '03001112223', email: 'ayesha@school.test', date_of_joining: '2024-08-01',
  photo_url: null, has_login: true, subject: 'Mathematics', father_name: 'Siddiq Ahmed', husband_name: null, religion: 'Islam',
  qualification: 'M.Sc Mathematics', address: 'Gulshan, Karachi', salary: '45000.00', date_of_birth: '1990-02-14', id_card: '42101-1234567-1',
  login_active: true, teaches: { classes: [{ id: 1, name: 'Class 1' }], sections: [{ id: 1, name: 'Class 1 A' }], subjects: [{ id: 3, name: 'Mathematics' }] },
}

/** The app wraps every page in a TooltipProvider. */
const wrapped = (page: Component, props: Record<string, unknown>) => defineComponent({ render: () => h(TooltipProvider, null, () => h(page, props)) })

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
    routes: ['teacher', 'employee'].flatMap((kind) => [
      { path: `/${kind}s`, name: `${kind}s`, component: stub },
      { path: `/${kind}s/import`, name: `import-${kind}s`, component: stub },
      { path: `/${kind}s/new`, name: `${kind}-new`, component: stub },
      { path: `/${kind}s/:id`, name: kind, component: stub },
      { path: `/${kind}s/:id/edit`, name: `${kind}-edit`, component: stub },
    ]),
  })
  await router.push(path)
  return router
}

describe('Staff pages', () => {
  it('lists teachers with their subject and login', async () => {
    vi.spyOn(api, 'listStaff').mockResolvedValue({
      data: [ayesha], links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' },
    })
    const router = await setup(['teacher.index', 'teacher.profile', 'teacher.add'], '/teachers')
    const wrapper = mount(wrapped(StaffListPage, { kind: 'teacher' }), { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('Ayesha Siddiqui')
    expect(wrapper.text()).toContain('Mathematics')
    expect(wrapper.text()).toContain('Add a teacher')
    expect(wrapper.find('a[href="/teachers/1"]').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Can sign in to the app"]').exists()).toBe(true)
  })

  it('shows teachers as cards with what they teach and one-tap contact', async () => {
    localStorage.setItem('aligarh-teachers-layout', 'cards')
    vi.spyOn(api, 'listStaff').mockResolvedValue({
      data: [{ ...ayesha, class_teacher_of: ['Class 1 A'], subjects_count: 3, periods_count: 18 }], links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' },
    })
    const router = await setup(['teacher.index', 'teacher.profile'], '/teachers')
    const wrapper = mount(wrapped(StaffListPage, { kind: 'teacher' }), { global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('Class teacher Class 1 A')
    expect(text).toContain('M.Sc Mathematics')
    expect(text).toContain('18Periods a week')
    expect(text).toContain('0300-1112223')
    expect(wrapper.find('a[href="mailto:ayesha@school.test"]').exists()).toBe(true)
    wrapper.unmount()
    localStorage.removeItem('aligarh-teachers-layout')
  })

  it('shows what a teacher teaches, and no edit link without permission', async () => {
    vi.spyOn(api, 'getStaff').mockResolvedValue(ayesha)
    const router = await setup(['teacher.profile'], '/teachers/1')
    const wrapper = mount(StaffProfilePage, { props: { kind: 'teacher', id: 1 }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('Ayesha Siddiqui')
    expect(text).toContain('Class 1 A')
    expect(text).toContain('M.Sc Mathematics')
    expect(text).toContain('Rs 45,000')
    expect(wrapper.find('a[href="/teachers/1/edit"]').exists()).toBe(false)
  })

  it('asks for the job and religion before adding an employee', async () => {
    const save = vi.spyOn(api, 'saveStaff')
    const router = await setup(['employee.add'], '/employees/new')
    const wrapper = mount(StaffFormPage, { props: { kind: 'employee' }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    await wrapper.find('form').trigger('submit')
    await vi.waitFor(() => expect(wrapper.text()).toContain('Enter the job, e.g. Accountant.'))
    expect(wrapper.text()).toContain('Enter the religion.')
    expect(wrapper.text()).toContain('Enter the name.')
    expect(wrapper.text()).toContain('Enter the monthly salary (0 if none).')
    expect(wrapper.text()).not.toContain("Father's name")
    expect(save).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('saves a teacher\'s changes and opens the profile', async () => {
    vi.spyOn(api, 'getStaff').mockResolvedValue(ayesha)
    const save = vi.spyOn(api, 'saveStaff').mockResolvedValue({ ...ayesha, name: 'Ayesha Khan' })
    const router = await setup(['teacher.edit', 'teacher.profile'], '/teachers/1/edit')
    const wrapper = mount(StaffFormPage, { props: { kind: 'teacher', id: 1 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    const name = wrapper.find<HTMLInputElement>('input[autocomplete="off"]')
    expect(name.element.value).toBe('Ayesha Siddiqui')
    await name.setValue('Ayesha Khan')
    await wrapper.find('form').trigger('submit')

    await vi.waitFor(() => expect(save).toHaveBeenCalled())
    const [, id, payload] = save.mock.calls[0]!
    expect(id).toBe(1)
    expect(payload).toMatchObject({ name: 'Ayesha Khan', gender: 'Female', salary: 45000, subject: 'Mathematics', f_name: 'Siddiq Ahmed', qualification: 'M.Sc Mathematics' })
    expect(payload.role).toBeUndefined()
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/teachers/1'))
    wrapper.unmount()
  })
})
