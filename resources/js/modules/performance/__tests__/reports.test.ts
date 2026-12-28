import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, AxiosHeaders } from 'axios'
import { createPinia, setActivePinia } from 'pinia'
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import { performanceRoutes } from '../routes'
import type { AttendanceAnalysis, AttentionReport, ClassReport, StudentPerformance, StudentReport, SubjectPerformance, SubjectReport } from '../types'

const head = {
  period: { session: '2025-2026', from: '2025-04-01', to: '2025-10-20' },
  rules: {
    student_weights: { exams: 50, quizzes: 20, attendance: 15, reviews: 15 }, subject_weights: { exams: 70, quizzes: 30 }, teacher_weights: { appraisal: 40, attendance: 25, results: 25, records: 10 }, employee_weights: { appraisal: 50, attendance: 50 },
    bands: { excellent: 85, good: 70, satisfactory: 55 }, subjects: { strong: 75, weak: 50, below_class: 15, drop: 15 }, attendance: { good: 95, low: 80 }, pass_mark: 40,
  },
}
const subject = (id: number, name: string, score: number | null, status: SubjectPerformance['status']): SubjectPerformance => ({
  id, name, score, status, exams: score, quizzes: null, change: null, class_average: 60, reasons: [], marks: [{ exam_id: 1, obtained: score ?? 0, total: 100, absent: score === null, percent: score, grade: 'B' }],
})
const ali: StudentPerformance = {
  student: { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', father_name: 'Tariq', photo_url: null, class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' } },
  listed: true, score: 72, band: 'good', parts: { exams: 66.67, quizzes: null, attendance: 90, reviews: 4 },
  subjects: [subject(1, 'English', 82, 'strong'), subject(2, 'Mathematics', 41, 'needs_work')],
  exams: [{ id: 1, name: 'Mid Term', date: '2025-09-01', obtained: 200, total: 300, percent: 66.67, grade: 'B', absent: false, class_average: 60 }],
  quizzes: { taken: 0, missed: 0 },
  attendance: { present: 18, absent: 1, leave: 1, days: 20, percent: 90, months: [{ month: '2025-09', present: 18, absent: 1, leave: 1, days: 20, percent: 90 }] },
  reviews: { average: 4, months: 1, points: [{ key: 'effort', label: 'Effort', average: 4 }], comment: { month: '2025-09', text: 'Joins in well.' } },
  remarks: { strengths: [{ key: 'strong', text: 'Strong in English (82%).' }], concerns: [{ key: 'weak', text: 'Weak in Mathematics (41%).' }], suggestions: [{ key: 'weak', text: 'Arrange extra lessons in Mathematics.' }] },
}
const nothing: StudentPerformance = {
  ...ali, score: null, band: null, parts: { exams: null, quizzes: null, attendance: null, reviews: null }, subjects: [], exams: [], attendance: null, reviews: null, remarks: { strengths: [], concerns: [], suggestions: [] },
}
const line = { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', photo_url: null, class: 'Class 1 A', score: 72, band: 'good' as const }
const totals = { present: 90, absent: 9, leave: 1, days: 100, percent: 90 }

const fail = (status: number, message: string) => new AxiosError(message, undefined, undefined, undefined, { status, data: { message }, statusText: '', headers: {}, config: { headers: new AxiosHeaders() } })

async function open(path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions: ['student-performance.index'],
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [{ id: 1, name: 'A' }, { id: 2, name: 'B' }] }] } } as never)
  const router = createRouter({ history: createMemoryHistory(), routes: performanceRoutes.map((route) => ({ ...route, path: `/${route.path}` })) })
  await router.push(path)
  const wrapper = mount(defineComponent({ setup: () => () => h(RouterView) }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}
// Loads the pages first, so the time that takes is not counted in the first test.
beforeAll(() => Promise.all(performanceRoutes.map((route) => (route.component as () => Promise<unknown>)())), 60_000)
const printButton = (wrapper: ReturnType<typeof mount>) => wrapper.findAll('button').find((item) => item.text() === 'Print')!

describe('Student performance report', () => {
  it('says in words where the student is strong and weak, and what to do', async () => {
    const load = vi.spyOn(api, 'getStudentReport').mockResolvedValue({ ...head, student: ali } as StudentReport)
    const { wrapper } = await open('/performance/students/1?from=2025-09-01&to=2025-09-30')
    expect(load).toHaveBeenCalledWith(1, { from: '2025-09-01', to: '2025-09-30' })
    const text = wrapper.text()
    expect(text).toContain('Strong in: English. Needs work in: Mathematics.')
    expect(text).toContain('66.67%')
    expect(text).toContain('Arrange extra lessons in Mathematics.')
    expect(text).toContain('There is no data for quizzes, so the rest count for more.')
    expect(text).toContain('Parent or guardian')
    expect(wrapper.find('[role=img][aria-label="Score 72 of 100, Good"]').exists()).toBe(true)
    const print = vi.spyOn(window, 'print').mockImplementation(() => {})
    await printButton(wrapper).trigger('click')
    expect(print).toHaveBeenCalled()
    wrapper.unmount()
  })

  it('never gives a low score for missing data', async () => {
    vi.spyOn(api, 'getStudentReport').mockResolvedValue({ ...head, student: nothing } as StudentReport)
    const { wrapper } = await open('/performance/students/1')
    expect(wrapper.text()).toContain('Not enough data')
    expect(wrapper.text()).toContain('No exam or quiz marks in this period.')
    expect(wrapper.text()).not.toContain('Needs support')
    wrapper.unmount()
  })

  it('shows that it is loading, then the error, and tries again', async () => {
    let reject: (reason: unknown) => void = () => {}
    const load = vi.spyOn(api, 'getStudentReport').mockReturnValueOnce(new Promise((_, no) => { reject = no }))
    const { wrapper } = await open('/performance/students/1')
    expect(wrapper.find('[aria-busy=true]').exists()).toBe(true)
    expect(printButton(wrapper).attributes('disabled')).toBeDefined()
    reject(fail(500, 'Server error'))
    await flushPromises()
    expect(wrapper.text()).toContain('The report could not be loaded')
    load.mockResolvedValue({ ...head, student: ali } as StudentReport)
    await wrapper.findAll('button').find((item) => item.text().includes('Try again'))!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Remarks and suggestions')
    wrapper.unmount()
  })

  it('prints a class with every student on a new page', async () => {
    const other = { ...nothing, student: { ...nothing.student, id: 3, name: 'Hamza Hussain' } }
    vi.spyOn(api, 'getClassStudents').mockResolvedValue({ ...head, class: { id: 1, name: 'Class 1' }, students: [ali, other] })
    const { wrapper } = await open('/performance/classes/1/students')
    const sheets = wrapper.findAll('article')
    expect(sheets.map((sheet) => sheet.classes('print-break'))).toEqual([false, true])
    expect(sheets.every((sheet) => sheet.text().includes('Demo School') && sheet.text().includes('Printed'))).toBe(true)
    wrapper.unmount()
  })
})

describe('Class and subject reports', () => {
  const report: ClassReport = {
    ...head, class: { id: 1, name: 'Class 1' },
    students: [{ ...line, parts: ali.parts, subjects: [{ id: 1, score: 82, status: 'strong' }, { id: 2, score: null, status: 'absent' }] }],
    subjects: [{ id: 1, name: 'English', class_average: 60, average: 82, strong: 1, needs_work: 0 }, { id: 2, name: 'Mathematics', class_average: null, average: null, strong: 0, needs_work: 0 }],
    exams: [], bands: [{ key: 'excellent', label: 'Excellent', count: 0 }, { key: 'good', label: 'Good', count: 1 }, { key: 'satisfactory', label: 'Satisfactory', count: 0 }, { key: 'needs_support', label: 'Needs support', count: 0 }],
    average: 72, attendance: 90,
  }

  it('marks strong, weak and missed subjects with text, not only a colour, and links on with the same dates', async () => {
    vi.spyOn(api, 'getClassReport').mockResolvedValue(report)
    const { wrapper } = await open('/performance/classes/1?from=2025-09-01&section=1')
    expect(api.getClassReport).toHaveBeenCalledWith(1, { from: '2025-09-01', to: undefined, section_id: 1 })
    const cells = wrapper.findAll('tbody tr td').map((cell) => cell.text().replace(/\s+/g, ' '))
    expect(cells[0]).toBe('82▲, Strong')
    expect(cells[1]).toBe('Abs, Absent')
    const links = wrapper.findAll('a').map((link) => link.attributes('href'))
    expect(links).toContain('/performance/students/1?from=2025-09-01')
    expect(links).toContain('/performance/classes/1/subjects/1?from=2025-09-01&section=1')
    expect(wrapper.find('.print-landscape').exists()).toBe(true)
    wrapper.unmount()
  })

  it('says so when a class has no students, and has nothing to print', async () => {
    vi.spyOn(api, 'getClassReport').mockResolvedValue({ ...report, students: [], subjects: [], average: null, attendance: null })
    const { wrapper } = await open('/performance/classes/1')
    expect(wrapper.text()).toContain('No student was in this class in this period.')
    expect(printButton(wrapper).attributes('disabled')).toBeDefined()
    wrapper.unmount()
  })

  it('compares one subject from exam to exam', async () => {
    const data: SubjectReport = {
      ...head, class: { id: 1, name: 'Class 1' }, subject: { id: 1, name: 'English' }, average: 82, quiz_average: null,
      exams: [{ id: 1, name: 'Mid Term', date: '2025-09-01', sat: 1, absent: 1, average: 82, highest: 82, lowest: 82, passed: 1, pass_rate: 100, grades: [{ grade: 'A', count: 1 }] }],
      students: [{ ...line, subject: subject(1, 'English', 82, 'strong') }, { ...line, id: 3, name: 'Hamza Hussain', subject: subject(1, 'English', null, 'absent') }],
    }
    vi.spyOn(api, 'getSubjectReport').mockResolvedValue(data)
    const { wrapper } = await open('/performance/classes/1/subjects/1')
    expect(wrapper.find('h1').text()).toBe('English, Class 1')
    expect(wrapper.text()).toContain('1 (100%)')
    expect(wrapper.findAll('tbody').at(-1)!.findAll('tr')[1]!.text()).toContain('Absent')
    wrapper.unmount()
  })
})

describe('School-wide reports', () => {
  it('lists who needs attention, the urgent ones first, with why', async () => {
    const data: AttentionReport = { ...head, looked_at: 4, students: [
      { ...line, attendance: 60, level: 'urgent', reasons: [{ key: 'attendance', text: 'Attendance is 60%.' }], suggestion: 'Call the parents.' },
      { ...line, id: 3, name: 'Hamza Hussain', attendance: 90, level: 'watch', reasons: [{ key: 'weak', text: 'Weak in Urdu (40%).' }], suggestion: null },
    ] }
    vi.spyOn(api, 'getAttention').mockResolvedValue(data)
    const { wrapper } = await open('/performance/attention?class=1')
    expect(api.getAttention).toHaveBeenCalledWith({ from: undefined, to: undefined, class_id: 1 })
    expect(wrapper.findAll('h2').map((item) => item.text())).toEqual(['Act now (1)', 'Keep an eye on (1)'])
    expect(wrapper.text()).toContain('Call the parents.')
    wrapper.unmount()
  })

  it('has good news when no one stands out', async () => {
    vi.spyOn(api, 'getAttention').mockResolvedValue({ ...head, looked_at: 4, students: [] })
    const { wrapper } = await open('/performance/attention')
    expect(wrapper.text()).toContain('None of the 4 students shows a warning sign')
    wrapper.unmount()
  })

  it('shows attendance by class, month and weekday', async () => {
    const data: AttendanceAnalysis = {
      ...head, total: totals, classes: [{ id: 1, name: 'Class 1', ...totals }], months: [{ month: '2025-09', ...totals, percent: 70 }], weekdays: [{ weekday: 1, ...totals }], low_count: 60,
      low: [{ id: 1, name: 'Ali Tariq', gr_no: null, class: 'Class 1 A', ...totals, percent: 55 }],
    }
    vi.spyOn(api, 'getAttendanceAnalysis').mockResolvedValue(data)
    const { wrapper } = await open('/performance/attendance')
    expect(wrapper.text()).toContain('The 1 lowest of 60.')
    expect(wrapper.text()).toContain('Mon')
    expect(wrapper.text()).toContain('(low)')
    wrapper.unmount()
  })

  it('refuses dates outside the session with the reason', async () => {
    vi.spyOn(api, 'getAttendanceAnalysis').mockRejectedValue(fail(422, 'The dates must be in the session.'))
    const { wrapper } = await open('/performance/attendance?from=2020-01-01')
    expect(wrapper.text()).toContain('These dates cannot be used')
    expect(wrapper.text()).toContain('The dates must be in the session.')
    wrapper.unmount()
  })
})

describe('Performance reports page', () => {
  it('opens a report only once what it needs is chosen', async () => {
    const { wrapper, router } = await open('/performance')
    const button = (name: string) => wrapper.find(`[aria-label="Open ${name}"]`)
    expect(button('Student performance report').attributes('disabled')).toBeDefined()
    expect(button('Students who need attention').attributes('disabled')).toBeUndefined()
    wrapper.findAllComponents({ name: 'Select' })[0]!.vm.$emit('update:modelValue', 1)
    await flushPromises()
    vi.spyOn(api, 'getAttention').mockResolvedValue({ ...head, looked_at: 0, students: [] })
    await button('Students who need attention').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.fullPath).toBe('/performance/attention?class=1')
    wrapper.unmount()
  })
})
