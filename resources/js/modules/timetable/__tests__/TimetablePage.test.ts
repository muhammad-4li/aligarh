import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import { Select } from '@/components/ui'
import CopyTimetableDialog from '../components/CopyTimetableDialog.vue'
import TimetablePage from '../pages/TimetablePage.vue'
import type { Timetable } from '../types'

const week: Timetable = {
  class: { id: 1, name: 'Class 1' },
  subjects: [{ id: 1, name: 'English', teacher: null }, { id: 2, name: 'Mathematics', teacher: { id: 1, name: 'Ayesha Siddiqui' } }],
  sections: [{
    id: 1, name: 'A',
    periods: [
      { id: 1, day: 'Monday', from_time: '08:00', to_time: '08:40', subject: { id: 1, name: 'English' }, teacher: null },
      { id: 2, day: 'Monday', from_time: '11:40', to_time: '12:20', subject: { id: 2, name: 'Mathematics' }, teacher: { id: 1, name: 'Ayesha Siddiqui' } },
    ],
  }],
}

async function mountPage(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [{ id: 1, name: 'A', gr_part: 'A' }] }] } } as never
    if (url === '/lookups/teachers') return { data: { data: [{ id: 1, name: 'Ayesha Siddiqui' }] } } as never
    return { data: { data: [] } } as never
  })
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/timetable', name: 'timetable', component: { template: '<p />' } }] })
  await router.push(path)
  const wrapper = mount(TimetablePage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}

describe('TimetablePage', () => {
  it('shows a section week in time order and adds a period after the last one', async () => {
    vi.spyOn(api, 'getTimetable').mockResolvedValue(week)
    const save = vi.spyOn(api, 'savePeriod').mockResolvedValue(week.sections[0]!.periods[0]!)
    const { wrapper } = await mountPage(['routines.index', 'routines.add', 'routines.edit'], '/timetable?class=1')

    expect(api.getTimetable).toHaveBeenCalledWith(1, undefined)
    expect(wrapper.text()).toContain('Class 1, Section A')
    expect(wrapper.text()).toContain('1st8:00–8:40 AM')
    expect(wrapper.text()).toContain('Break2nd11:40 AM–12:20 PM')
    expect(wrapper.text()).toContain('Periods a week:English 1Mathematics 1')
    expect(wrapper.text()).not.toContain('Sunday')

    await wrapper.find('[aria-label="Add a period on Monday"]').trigger('click')
    await flushPromises()
    const times = document.querySelectorAll<HTMLInputElement>('#period-form input[type="time"]')
    expect([times[0]!.value, times[1]!.value]).toEqual(['12:20', '13:00'])

    document.querySelector<HTMLFormElement>('#period-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await vi.waitFor(() => expect(document.body.textContent).toContain('Choose the subject.'))
    expect(save).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('shows a teacher\'s week with classes and no editing', async () => {
    vi.spyOn(api, 'getTeacherTimetable').mockResolvedValue({
      teacher: { id: 1, name: 'Ayesha Siddiqui' },
      periods: [{ id: 2, day: 'Sunday', from_time: '09:00', to_time: '09:40', subject: { id: 2, name: 'Mathematics' }, teacher: { id: 1, name: 'Ayesha Siddiqui' }, class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' } }],
    })
    const { wrapper } = await mountPage(['routines.index'], '/timetable?view=teacher&teacher=1')

    expect(wrapper.text()).toContain('1 period a week')
    expect(wrapper.text()).toContain('Class 1 A')
    expect(wrapper.text()).toContain('Sunday')
    expect(wrapper.find('[aria-label^="Add a period"]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('shows the week by day too, and prints a sheet per section with the key of subjects', async () => {
    localStorage.setItem('aligarh-timetable-layout', 'columns')
    vi.spyOn(api, 'getTimetable').mockResolvedValue(week)
    const print = vi.spyOn(window, 'print').mockImplementation(() => undefined)
    const { wrapper } = await mountPage(['routines.index', 'routines.print'], '/timetable?class=1')

    expect(wrapper.text()).toContain('8:00 to 8:40 AM')
    expect(wrapper.text()).toContain('11:40 AM to 12:20 PM')
    const trigger = wrapper.findAll('button').find((button) => button.text().includes('Print'))!
    await trigger.trigger('keydown', { key: 'Enter' })
    await flushPromises()
    const item = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')].find((element) => element.textContent?.includes('This class'))!
    item.click()
    await flushPromises()
    expect(print).toHaveBeenCalled()
    const sheet = wrapper.find('.print-landscape')
    expect(sheet.text()).toContain('Class timetable')
    expect(sheet.text()).toContain('Class 1 · Section A')
    expect(sheet.text()).toContain('2 periods a week')
    expect(sheet.text()).toContain('MathematicsAyesha Siddiqui1')
    expect(sheet.text()).toContain('Powered by HashManagement')
    wrapper.unmount()
    localStorage.removeItem('aligarh-timetable-layout')
  })

  it('copies a week to another section and says what was left out', async () => {
    vi.spyOn(api, 'getTimetable').mockResolvedValue(week)
    const copy = vi.spyOn(api, 'copyTimetable').mockResolvedValue({ made: 1, skipped: ['Monday 8:00 AM, English: Urdu is there already.'] })
    const { wrapper } = await mountPage(['routines.index', 'routines.add'], '/timetable?class=1')
    await wrapper.findAll('button').find((item) => item.text() === 'Copy to a section')!.trigger('click')
    await flushPromises()
    wrapper.getComponent(CopyTimetableDialog).getComponent(Select).vm.$emit('update:modelValue', '2')
    await flushPromises()
    ;[...document.querySelectorAll('button')].find((item) => item.textContent?.trim() === 'Copy')!.click()
    await flushPromises()
    expect(copy).toHaveBeenCalledWith(1, 2)
    expect(document.body.textContent).toContain('Urdu is there already.')
    wrapper.unmount()
  })
})
