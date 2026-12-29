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
import SubjectsPage from '../pages/SubjectsPage.vue'
import CopySubjectsDialog from '../components/CopySubjectsDialog.vue'
import { Select } from '@/components/ui'
import { refreshClassOptions } from '@/lib/lookups/classes'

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

  it('shows each subject with its marks, sections, teachers and periods, ready to print', async () => {
    setActivePinia(createPinia())
    useAuthStore().me = {
      user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
      school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
      academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions: ['manage-subjects.index', 'routines.index'],
    } as never
    vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [{ id: 2, name: 'Class 2', gr_prefix: 'C2', sections: [] }] } } as never)
    await refreshClassOptions()
    vi.spyOn(api, 'listSubjects').mockResolvedValue([
      { id: 5, class_id: 2, name: 'Science', book: 'Science 2', teacher: { id: 1, name: 'Ms Ayesha' }, examinable: true,
        mark_parts: [{ name: 'Theory', marks: 75 }, { name: 'Practical', marks: 25 }], periods_per_week: 6,
        sections: [{ section: { id: 3, name: 'A' }, teacher: { id: 1, name: 'Ms Ayesha' }, periods: 6 }] },
      { id: 6, class_id: 2, name: 'Art', book: 'None', teacher: null, examinable: false, mark_parts: [], periods_per_week: 0, sections: [] },
    ])
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<p />' } }, { path: '/timetable', name: 'timetable', component: { template: '<p />' } }] })
    await router.push('/?class=2')
    const wrapper = mount(SubjectsPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('Theory 75 + Practical 25')
    expect(text).toContain('A · Ms Ayesha')
    expect(text).toContain('Not on the timetable')
    expect(text).toContain('1 subject has no subject teacher yet.')
    expect(wrapper.find('header').text()).toContain('SubjectsClass 2Session 2025-2026')
    expect(wrapper.find('a[href="/timetable?class=2"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Print')
    wrapper.unmount()
  })

  it('copies the subjects a class does not have yet', async () => {
    const router = await setup(['manage-subjects.add'])
    const subject = (id: number, class_id: number, name: string) => ({ id, class_id, name, book: 'None', teacher: null, examinable: true, mark_parts: [], sections: [], periods_per_week: 0 })
    vi.spyOn(http, 'get').mockImplementation(async (url: string) => ({ data: { data: url === '/lookups/classes' ? [{ id: 1, name: 'Class 1', gr_prefix: '', sections: [] }, { id: 2, name: 'Class 2', gr_prefix: '', sections: [] }] : [] } }) as never)
    vi.spyOn(api, 'listSubjects').mockImplementation(async (id) => (id === 2 ? [subject(4, 2, 'English'), subject(5, 2, 'Science')] : [subject(1, 1, 'english')]) as never)
    const copy = vi.spyOn(api, 'copySubjects').mockResolvedValue({ made: 1, skipped: [] })
    refreshClassOptions()
    await router.push('/?class=1')
    const wrapper = mount(SubjectsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    await wrapper.findAll('button').find((item) => item.text() === 'Copy from a class')!.trigger('click')
    await flushPromises()
    const dialog = wrapper.getComponent(CopySubjectsDialog)
    dialog.getComponent(Select).vm.$emit('update:modelValue', '2')
    await flushPromises()
    expect(document.body.textContent).toContain('already there')
    const button = [...document.querySelectorAll('button')].find((item) => item.textContent?.trim() === 'Copy 1 subject')!
    button.click()
    await flushPromises()
    expect(copy).toHaveBeenCalledWith({ from_class_id: 2, to_class_id: 1, subject_ids: [5], teachers: false })
    wrapper.unmount()
  })
})
