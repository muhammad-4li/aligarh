import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { DEVELOPER } from '@/lib/permissions'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import ClassesPage from '../pages/ClassesPage.vue'
import GradesPage from '../pages/GradesPage.vue'

async function setup(permissions: string[], isDeveloper = false) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: isDeveloper },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [] } } as never)
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<p />' } }] })
  await router.push('/')
  return router
}

describe('Academic setup pages', () => {
  it('shows classes with their sections and how full each is', async () => {
    vi.spyOn(api, 'listClasses').mockResolvedValue([
      {
        id: 1, name: 'Class 1', numeric_name: 1, gr_prefix: 'C1', teacher: { id: 1, name: 'Ms Ayesha' }, studying: 31, subjects: 3,
        sections: [
          { id: 1, class_id: 1, name: 'Section A', nick_name: 'A', capacity: 30, teacher: null, studying: 31 },
          { id: 2, class_id: 1, name: 'Section B', nick_name: 'B', capacity: 0, teacher: null, studying: 0 },
        ],
      },
    ])
    const router = await setup(['manage-classes.index', 'manage-classes.add', 'manage-sections.add'])
    const wrapper = mount(ClassesPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('GR prefix C1 · Ms Ayesha')
    expect(text).toContain('31 of 30 seats taken')
    expect(text).toContain('0 studying, no seat limit')
    expect(text).toContain('Add a section')
    expect(wrapper.find('[role="progressbar"] div').classes()).toContain('bg-danger')
  })

  it('warns about gaps in the grade scale and catches overlaps before saving', async () => {
    vi.spyOn(api, 'listGrades').mockResolvedValue([
      { id: 1, from_percent: 80, to_percent: 100, grade: 'A+', name: 'Excellent' },
      { id: 2, from_percent: 50, to_percent: 69.99, grade: 'B', name: 'Good' },
    ])
    const save = vi.spyOn(api, 'saveGrades')
    const router = await setup(['exam-grades.index', 'exam-grades.update'])
    const wrapper = mount(GradesPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('No grade covers 0 to 50 and 70 to 80 percent')

    await wrapper.find('input[aria-label="To percent, row 2"]').setValue('85')
    await wrapper.findAll('button').find((button) => button.text().includes('Save grades'))!.trigger('click')
    await flushPromises()
    expect(save).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Overlaps grade B.')
  })

  it('treats academic sessions as a developer-only page', async () => {
    await setup(['dashboard'], false)
    expect(useAuthStore().can(DEVELOPER)).toBe(false)
    await setup(['dashboard'], true)
    expect(useAuthStore().can(DEVELOPER)).toBe(true)
  })
})
