import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { http } from '@/lib/http'
import { navigation } from '@/router/nav'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import { performanceRoutes } from '../routes'
import type { StaffAppraisals, StaffOverview, StaffPerformance } from '../types'

const head = {
  period: { session: '2025-2026', from: '2025-04-01', to: '2025-10-20' },
  rules: {
    student_weights: { exams: 50, quizzes: 20, attendance: 15, reviews: 15 }, subject_weights: { exams: 70, quizzes: 30 },
    teacher_weights: { appraisal: 40, attendance: 25, results: 25, records: 10 }, employee_weights: { appraisal: 50, attendance: 50 },
    bands: { excellent: 85, good: 70, satisfactory: 55 }, subjects: { strong: 75, weak: 50, below_class: 15, drop: 15 }, attendance: { good: 95, low: 80 }, pass_mark: 40,
  },
}
const person = { id: 1, kind: 'teacher' as const, name: 'Ayesha Siddiqui', job: 'Mathematics', joined: '2022-08-01', photo_url: null }
const ayesha: StaffPerformance = {
  person, score: 78, band: 'good', parts: { appraisal: 4.5, attendance: 90, results: null, records: 75 },
  attendance: { present: 18, absent: 1, leave: 1, days: 20, percent: 90, months: [{ month: '2025-09', present: 18, absent: 1, leave: 1, days: 20, percent: 90 }] },
  appraisal: { average: 4.5, count: 1, points: [{ key: 'teaching', label: 'Teaching', average: 4.5 }], comment: { date: '2025-10-10', text: 'Clear lessons.' }, history: [{ id: 1, date: '2025-10-10', average: 4.5, by: 'admin' }] },
  teaching: {
    periods: 6, periods_average: 5, days: [{ day: 'Monday', periods: 6 }], average: 60, others: 50, pass_rate: 90, results: null,
    subjects: [{ id: 1, name: 'English', class: 'Class 1', students: 20, average: 60, others: 50, pass_rate: 90, before: 55, now: 65 }],
  },
  records: { percent: 75, marks: { done: 3, expected: 4, missing: [{ exam: 'Mid Term', subject: 'English', class: 'Class 1' }] }, quizzes: null, reviews: null },
  remarks: { strengths: [], concerns: [{ key: 'marks', text: 'Marks are not entered for English (Class 1) in Mid Term.' }], suggestions: [] },
}
const imran: StaffPerformance = {
  ...ayesha, person: { ...person, id: 2, kind: 'employee', name: 'Imran Khan', job: 'Accountant' }, score: null, band: null,
  parts: { appraisal: null, attendance: 90, results: null, records: null }, appraisal: null, teaching: null, records: null, remarks: { strengths: [], concerns: [], suggestions: [{ key: 'appraise', text: 'Add an appraisal.' }] },
}
const appraisals: StaffAppraisals = {
  person: { id: 1, name: 'Ayesha Siddiqui' }, own: false, points: [{ key: 'teaching', label: 'Teaching' }, { key: 'planning', label: 'Planning' }],
  appraisals: [{ id: 7, date: '2025-06-10', ratings: { teaching: 4, planning: 3 }, average: 3.5, comment: 'Good start.', by: 'admin' }],
}

beforeAll(() => Promise.all(performanceRoutes.map((route) => (route.component as () => Promise<unknown>)())), 60_000)

async function open(path: string, permissions = ['staff-performance.index', 'staff-appraisals.make']) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [] } } as never)
  const router = createRouter({ history: createMemoryHistory(), routes: performanceRoutes.map((route) => ({ ...route, path: `/${route.path}` })) })
  await router.push(path)
  const wrapper = mount(defineComponent({ setup: () => () => h(RouterView) }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}
const inDialog = (text: string) => [...document.querySelectorAll<HTMLButtonElement>('[role=dialog] button')].find((item) => item.textContent?.includes(text))

describe('Staff reports', () => {
  it("compares a teacher's results with the same class, and says what is missing from the score", async () => {
    vi.spyOn(api, 'getStaffReport').mockResolvedValue({ ...head, staff: ayesha })
    const { wrapper } = await open('/performance/teachers/1?from=2025-09-01')
    expect(api.getStaffReport).toHaveBeenCalledWith('teacher', 1, { from: '2025-09-01', to: undefined })
    const text = wrapper.text()
    expect(wrapper.find('.print-table tbody tr').text()).toContain('+10▲')
    expect(text).toContain('55% to 65%')
    expect(text).toContain('3 of 4')
    expect(text).toContain('There is no data for results, so the rest count for more.')
    wrapper.unmount()
  })

  it('shows an employee without teaching, and no score before an appraisal', async () => {
    vi.spyOn(api, 'getStaffReport').mockResolvedValue({ ...head, staff: imran })
    const { wrapper } = await open('/performance/employees/2', ['staff-performance.index'])
    expect(wrapper.text()).toContain('Not enough data')
    expect(wrapper.text()).toContain('A score needs an appraisal.')
    expect(wrapper.text()).not.toContain('Periods a week')
    expect(wrapper.findAll('button').some((item) => item.text() === 'Appraise')).toBe(false)
    wrapper.unmount()
  })

  it('puts everyone side by side, those without a figure last', async () => {
    const line = { person, score: 70, band: 'good' as const, parts: ayesha.parts, absent: 1, leave: 1, periods: 6, average: 60, others: 50, pass_rate: 90 }
    const data: StaffOverview = {
      ...head, kind: 'teacher', average: 75, attendance: 90, appraised: 2, bands: [{ key: 'good', label: 'Good', count: 2 }],
      people: [{ ...line, person: { ...person, id: 3, name: 'A' }, score: null, band: null }, { ...line, person: { ...person, id: 4, name: 'B' }, parts: { ...line.parts, attendance: 60 } }, { ...line, person: { ...person, id: 5, name: 'C' }, score: 80 }],
    }
    vi.spyOn(api, 'getStaffOverview').mockResolvedValue(data)
    const { wrapper } = await open('/performance/teachers')
    const names = () => wrapper.findAll('.print-table tbody tr td:first-child').map((cell) => cell.text())
    expect(names()).toEqual(['A', 'B', 'C'])
    expect(wrapper.text()).toContain('60%▼ (low)')
    wrapper.findComponent({ name: 'Select' }).vm.$emit('update:modelValue', 'score')
    await flushPromises()
    expect(names()).toEqual(['C', 'B', 'A'])
    wrapper.unmount()
  })

  it('offers only the reports the user may see', async () => {
    const { wrapper } = await open('/performance', ['staff-performance.index'])
    expect(wrapper.findAll('h2').map((item) => item.text())).toContain('Teachers and staff')
    expect(wrapper.text()).not.toContain('Attendance analysis')
    expect(navigation.flatMap((group) => group.items).find((item) => item.label === 'Performance')!.permission).toContain('staff-performance.index')
    wrapper.unmount()
  })
})

describe('Appraisals', () => {
  async function appraise(sheet: StaffAppraisals = appraisals) {
    vi.spyOn(api, 'getStaffReport').mockResolvedValue({ ...head, staff: ayesha })
    vi.spyOn(api, 'getStaffAppraisals').mockResolvedValue(sheet)
    const { wrapper } = await open('/performance/teachers/1')
    await wrapper.findAll('button').find((item) => item.text() === 'Appraise')!.trigger('click')
    await flushPromises()
    return wrapper
  }

  it('needs every point, saves with the keyboard and loads the report again', async () => {
    const wrapper = await appraise()
    const save = vi.spyOn(api, 'saveStaffAppraisal').mockResolvedValue(appraisals.appraisals[0]!)
    const stars = document.querySelectorAll<HTMLElement>('[role=dialog] [data-rating]')
    const press = (item: HTMLElement, key: string) => item.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }))
    press(stars[0]!, '4')
    await flushPromises()
    expect(document.activeElement).toBe(stars[1])
    expect(inDialog('Save appraisal')!.disabled).toBe(true)
    press(stars[1]!, '5')
    await flushPromises()
    const loads = vi.mocked(api.getStaffReport).mock.calls.length
    document.querySelector<HTMLFormElement>('#appraisal-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await flushPromises()
    expect(save).toHaveBeenCalledWith('teacher', 1, null, { date: expect.stringMatching(/^\d{4}-\d{2}-\d{2}$/), ratings: { teaching: 4, planning: 5 }, comment: null })
    expect(vi.mocked(api.getStaffReport).mock.calls.length).toBe(loads + 1)
    wrapper.unmount()
  })

  it('changes an earlier one, and asks before removing it', async () => {
    const wrapper = await appraise()
    const remove = vi.spyOn(api, 'deleteStaffAppraisal').mockResolvedValue()
    document.querySelector<HTMLButtonElement>('[aria-label^="Change the appraisal"]')!.click()
    await flushPromises()
    expect(document.querySelector<HTMLTextAreaElement>('[role=dialog] textarea')!.value).toBe('Good start.')
    expect(inDialog('Save changes')!.disabled).toBe(false)
    const bin = document.querySelector<HTMLButtonElement>('[aria-label^="Remove the appraisal"]')!
    bin.click()
    await flushPromises()
    expect(confirmState.open).toBe(true)
    settleConfirm(false)
    await flushPromises()
    expect(remove).not.toHaveBeenCalled()
    bin.click()
    settleConfirm(true)
    await flushPromises()
    expect(remove).toHaveBeenCalledWith(7)
    wrapper.unmount()
  })

  it('does not let people appraise themselves', async () => {
    const wrapper = await appraise({ ...appraisals, own: true })
    expect(document.querySelector('[role=dialog]')!.textContent).toContain('You cannot appraise yourself.')
    expect(document.querySelector('[role=dialog] [data-rating]')).toBeNull()
    expect(inDialog('Save')).toBeUndefined()
    wrapper.unmount()
  })
})
