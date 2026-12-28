import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import MarksSheetPage from '../pages/MarksSheetPage.vue'
import ResultsPage from '../pages/ResultsPage.vue'
import type { SubjectMarks } from '../types'

const sheet: SubjectMarks = {
  exam: { id: 1, name: 'First Term Exam' },
  subject: { id: 2, name: 'Mathematics', class_id: 1 },
  parts: [{ name: 'Theory', marks: 60 }, { name: 'Oral', marks: 40 }],
  total_marks: 100,
  saved: false,
  students: [
    { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', marks: null, total: null },
    { id: 3, name: 'Hamza Hussain', gr_no: 'GR-103', marks: [{ marks: null, present: false }, { marks: 30, present: true }], total: 30 },
  ],
}

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never
    return { data: { data: [] } } as never
  })
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/results', name: 'results', component: stub },
      { path: '/results/:exam/subjects/:subject', name: 'result-marks', component: stub },
      { path: '/results/:exam/classes/:class', name: 'result-class-marks', component: stub },
    ],
  })
  await router.push(path)
  return router
}

describe('Results pages', () => {
  it('shows each subject with how many students have marks', async () => {
    vi.spyOn(api, 'listActiveExams').mockResolvedValue([{ id: 1, name: 'First Term Exam' }])
    vi.spyOn(api, 'getClassMarks').mockResolvedValue({
      exam: { id: 1, name: 'First Term Exam' }, class: { id: 1, name: 'Class 1' }, students: 2,
      subjects: [
        { id: 1, name: 'English', parts: [{ name: 'Marks', marks: 100 }], total_marks: 100, entered: 0 },
        { id: 2, name: 'Mathematics', parts: sheet.parts, total_marks: 100, entered: 2 },
      ],
    })
    const router = await setup(['manage-result.index', 'manage-result.make'], '/results?class=1')
    const wrapper = mount(ResultsPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(api.getClassMarks).toHaveBeenCalledWith(1, 1)
    expect(wrapper.text()).toContain('Theory 60 + Oral 40 = 100')
    expect(wrapper.text()).toContain('2 of 2 students')
    expect(wrapper.find('a[href="/results/1/subjects/2"]').text()).toContain('Change marks')
    expect(wrapper.find('a[href="/results/1/classes/1"]').text()).toContain('Enter all subjects')
    expect(wrapper.text()).not.toContain('Remarks')
  })

  it('checks marks against each part and sends absent parts', async () => {
    vi.spyOn(api, 'getSubjectMarks').mockResolvedValue(sheet)
    const save = vi.spyOn(api, 'saveSubjectMarks').mockResolvedValue({ ...sheet, saved: true })
    const router = await setup(['manage-result.make'], '/results/1/subjects/2')
    const wrapper = mount(MarksSheetPage, { props: { examId: 1, subjectId: 2 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('1 of 2 students have marks')
    const theory = wrapper.find('[data-cell="0-0"]')
    await theory.setValue('61')
    expect(wrapper.text()).toContain('Out of 60')
    expect(wrapper.text()).toContain('1 student needs every part filled')

    await theory.setValue('55')
    await wrapper.find('[data-cell="0-1"]').setValue('38.5')
    expect(wrapper.text()).toContain('93.5')

    await wrapper.findAll('button').find((button) => button.text().includes('Save marks'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(1, 2, {
      parts: sheet.parts,
      students: [
        { id: 1, marks: [{ present: true, marks: 55 }, { present: true, marks: 38.5 }] },
        { id: 3, marks: [{ present: false, marks: null }, { present: true, marks: 30 }] },
      ],
    })
    wrapper.unmount()
  })
})
