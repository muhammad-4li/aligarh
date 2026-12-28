import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import StudentReviewsPage from '../pages/StudentReviewsPage.vue'
import type { StudentReviews } from '../types'

const points = ['participation', 'homework', 'behaviour', 'effort', 'punctuality'].map((key) => ({ key, label: key[0]!.toUpperCase() + key.slice(1) }))
const sheet: StudentReviews = {
  month: '2025-10', points,
  students: [
    { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', photo_url: null, ratings: { participation: 4, homework: 3, behaviour: 5, effort: 4, punctuality: 5 }, comment: 'Joins in well.' },
    { id: 3, name: 'Hamza Hussain', gr_no: 'GR-103', photo_url: null, ratings: null, comment: null },
  ],
}

async function open(path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' }, academic_sessions: [], permissions: ['student-reviews.make'],
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never)
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/student-reviews', name: 'student-reviews', component: { template: '<p />' } }] })
  await router.push(path)
  const wrapper = mount(StudentReviewsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return wrapper
}

describe('Student reviews page', () => {
  it('asks for a class first', async () => {
    const load = vi.spyOn(api, 'getStudentReviews')
    const wrapper = await open('/student-reviews')
    expect(wrapper.text()).toContain('Choose a class')
    expect(load).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('rates with the keyboard, needs every point, and sends only what changed', async () => {
    vi.spyOn(api, 'getStudentReviews').mockResolvedValue(sheet)
    const save = vi.spyOn(api, 'saveStudentReviews').mockResolvedValue(sheet)
    const wrapper = await open('/student-reviews?class=1&month=2025-10')
    const button = () => wrapper.findAll('button').find((item) => item.text().includes('Save reviews'))!

    expect(api.getStudentReviews).toHaveBeenCalledWith({ month: '2025-10', class_id: 1, section_id: undefined })
    expect(wrapper.text()).toContain('1 of 2 rated')
    expect(button().attributes('disabled')).toBeDefined()

    const ratings = wrapper.findAll('[data-rating]')
    expect(ratings).toHaveLength(10)
    expect(ratings[0]!.attributes('aria-valuetext')).toBe('4 of 5, Good')
    await ratings[5]!.trigger('keydown', { key: '3' })
    expect(document.activeElement).toBe(ratings[6]!.element)
    expect(wrapper.text()).toContain('1 student is only partly rated')
    expect(button().attributes('disabled')).toBeDefined()

    for (const index of [6, 7, 8]) await ratings[index]!.trigger('keydown', { key: '4' })
    await ratings[9]!.find('[data-star="5"]').trigger('click')
    expect(wrapper.text()).toContain('2 of 2 rated · not saved')

    await button().trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith({ month: '2025-10', class_id: 1, section_id: undefined }, [
      { student_id: 3, ratings: { participation: 3, homework: 4, behaviour: 4, effort: 4, punctuality: 5 }, comment: null },
    ])
    wrapper.unmount()
  })

  it('clears a review, and will not save a comment without ratings', async () => {
    vi.spyOn(api, 'getStudentReviews').mockResolvedValue(sheet)
    const save = vi.spyOn(api, 'saveStudentReviews').mockResolvedValue(sheet)
    const wrapper = await open('/student-reviews?class=1&month=2025-10')

    await wrapper.find('[aria-label="Comment on Hamza Hussain"]').setValue('Quiet this month')
    expect(wrapper.text()).toContain('Add the ratings to keep the comment.')
    await wrapper.find('[aria-label="Clear Hamza Hussain\'s review"]').trigger('click')
    await wrapper.find('[aria-label="Clear Ali Tariq\'s review"]').trigger('click')
    await wrapper.findAll('button').find((item) => item.text().includes('Save reviews'))!.trigger('click')
    await flushPromises()
    expect(save.mock.calls[0]![1]).toEqual([{ student_id: 1, ratings: null, comment: null }])
    wrapper.unmount()
  })
})
