import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { TooltipProvider } from 'reka-ui'
import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h, type Component } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import LeaveFormDialog from '../components/LeaveFormDialog.vue'
import AttendancePage from '../pages/AttendancePage.vue'
import LeavePage from '../pages/LeavePage.vue'
import type { AttendancePerson } from '../types'

const people: AttendancePerson[] = [
  { id: 1, name: 'Ali Tariq', detail: 'GR-101', photo_url: null, status: 'present', leave: null },
  { id: 3, name: 'Hamza Hussain', detail: 'GR-103', photo_url: null, status: null, leave: { id: 9, from_date: '2025-10-20', to_date: '2025-10-21', remarks: 'Fever' } },
  { id: 5, name: 'Usman Ali', detail: 'GR-105', photo_url: null, status: null, leave: null },
]

const wrapped = (page: Component, props: Record<string, unknown>) => defineComponent({ render: () => h(TooltipProvider, null, () => h(page, props)) })

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [{ id: 1, name: 'A', gr_part: 'A' }] }] } } as never
    if (url === '/lookups/students') return { data: { data: [{ id: 1, name: 'Ali Tariq', detail: 'GR-101 · Class 1' }] } } as never
    return { data: { data: [] } } as never
  })
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/attendance/students', name: 'attendance-students', component: stub },
      { path: '/attendance/leave', name: 'attendance-leave', component: stub },
    ],
  })
  await router.push(path)
  return router
}

describe('Attendance pages', () => {
  it('marks a day: everyone present, leave kept, only changes sent', async () => {
    vi.spyOn(api, 'getSheet').mockResolvedValue({ date: '2025-10-20', people })
    const save = vi.spyOn(api, 'saveSheet').mockImplementation(async (_kind, _query, records) => ({
      date: '2025-10-20', people: people.map((person) => ({ ...person, status: records.find((r) => r.id === person.id)?.status ?? person.status })),
    }))
    const router = await setup(['student-attendance.index', 'student-attendance.make', 'attendance-leave.index'], '/attendance/students?class=1&date=2025-10-20')
    const wrapper = mount(wrapped(AttendancePage, { kind: 'students' }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(api.getSheet).toHaveBeenCalledWith('students', { date: '2025-10-20', class_id: 1, section_id: undefined })
    expect(wrapper.text()).toContain('1 present')
    expect(wrapper.text()).toContain('2 not marked')
    expect(wrapper.text()).toContain('On leave')

    await wrapper.findAll('button').find((b) => b.text().includes('Mark everyone present'))!.trigger('click')
    expect(wrapper.text()).toContain('2 changes not saved')
    expect(wrapper.text()).toContain('1 on leave')

    // Tapping the chosen mark again clears it.
    const usman = wrapper.findAll('[role="radiogroup"]')[2]!
    await usman.findAll('[role="radio"]')[0]!.trigger('click')
    expect(wrapper.text()).toContain('1 change not saved')

    await wrapper.findAll('button').find((b) => b.text().includes('Save attendance'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith('students', { date: '2025-10-20', class_id: 1, section_id: undefined }, [{ id: 3, status: 'leave' }])
    expect(wrapper.text()).toContain('All saved')
    wrapper.unmount()
  })

  it('asks for a class first, and shows weekends as closed', async () => {
    const sheet = vi.spyOn(api, 'getSheet')
    let router = await setup(['student-attendance.make'], '/attendance/students')
    let wrapper = mount(wrapped(AttendancePage, { kind: 'students' }), { global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(wrapper.text()).toContain('Choose a class')

    router = await setup(['student-attendance.make'], '/attendance/students?class=1&date=2025-10-18')
    wrapper = mount(wrapped(AttendancePage, { kind: 'students' }), { global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(wrapper.text()).toContain('Saturday is a weekend day')
    expect(sheet).not.toHaveBeenCalled()
  })

  it('shows the month sheet with marks and totals', async () => {
    vi.spyOn(api, 'getReport').mockResolvedValue({
      month: '2025-10',
      days: [{ day: 17, date: '2025-10-17', weekend: false }, { day: 18, date: '2025-10-18', weekend: true }, { day: 20, date: '2025-10-20', weekend: false }],
      people: [{ id: 1, name: 'Ayesha Siddiqui', detail: 'Mathematics', marks: { 17: 'present', 20: 'absent' }, present: 1, absent: 1, leave: 0 }],
    })
    const router = await setup(['teacher-attendance.report'], '/attendance/students?view=month&month=2025-10')
    const wrapper = mount(wrapped(AttendancePage, { kind: 'teachers' }), { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(api.getReport).toHaveBeenCalledWith('teachers', { month: '2025-10' })
    const cells = wrapper.findAll('tbody td').map((cell) => cell.text())
    expect(cells.slice(0, 3)).toEqual(['P', '', 'A'])
    expect(wrapper.text()).toContain('50%')
    expect(wrapper.text()).not.toContain('Take attendance')
  })

  it('lists leave and checks the dates before adding one', async () => {
    vi.spyOn(api, 'listLeaves').mockResolvedValue({
      data: [{ id: 9, type: 'student', person: { id: 3, name: 'Hamza Hussain', detail: 'GR-103' }, from_date: '2025-10-20', to_date: '2025-10-21', days: 2, remarks: 'Fever' }],
      links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' },
    })
    const router = await setup(['attendance-leave.index', 'attendance-leave.make'], '/attendance/leave')
    const page = mount(LeavePage, { global: { plugins: [router, createHead()] } })
    await flushPromises()
    expect(page.text()).toContain('Hamza Hussain')
    expect(page.text()).toContain('2 days')
    expect(page.find('[aria-label="Actions for the leave of Hamza Hussain"]').exists()).toBe(false)

    const save = vi.spyOn(api, 'saveLeave')
    const dialog = mount(LeaveFormDialog, { props: { open: true }, global: { plugins: [router] }, attachTo: document.body })
    await flushPromises()
    const dates = document.querySelectorAll<HTMLInputElement>('#leave-form input[data-date-input]')
    dates[0]!.value = '2025-10-22'
    dates[0]!.dispatchEvent(new Event('input'))
    dates[1]!.value = '2025-10-21'
    dates[1]!.dispatchEvent(new Event('input'))
    document.querySelector<HTMLFormElement>('#leave-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await vi.waitFor(() => expect(document.body.textContent).toContain('The last day cannot be before the first day.'))
    expect(document.body.textContent).toContain('Choose the person.')
    expect(save).not.toHaveBeenCalled()
    dialog.unmount()
  })
})
