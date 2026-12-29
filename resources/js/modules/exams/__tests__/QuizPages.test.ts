import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import QuizMarksPage from '../pages/QuizMarksPage.vue'
import QuizzesPage from '../pages/QuizzesPage.vue'
import type { Quiz } from '../types'

const quiz: Quiz = {
  id: 'a1b2c3d4-0000-4000-8000-000000000001', title: 'Tables 2 to 5', date: '2025-10-15',
  class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' }, subject: { id: 2, name: 'Mathematics' }, teacher: { id: 1, name: 'Ayesha Siddiqui' }, total_marks: 20, marked: 1,
}

async function setup(permissions: string[], path: string) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockResolvedValue({ data: { data: [] } } as never)
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/quizzes', name: 'quizzes', component: stub }, { path: '/quizzes/:id', name: 'quiz-marks', component: stub }],
  })
  await router.push(path)
  return router
}

describe('Quiz pages', () => {
  it('fills the marks from a column copied from Excel', async () => {
    const student = (id: number, name: string) => ({ id, name, gr_no: null, present: null, marks: null })
    vi.spyOn(api, 'getQuizResults').mockResolvedValue({ quiz, students: [student(1, 'Ali'), student(2, 'Sara'), student(3, 'Hamza')] })
    const save = vi.spyOn(api, 'saveQuizResults').mockImplementation(async () => ({ quiz, students: [] }))
    const router = await setup(['quizresult.create'], '/quizzes/1')
    const wrapper = mount(QuizMarksPage, { props: { id: quiz.id }, global: { plugins: [router, createHead()] } })
    await flushPromises()
    await wrapper.findAll('input[data-row]')[0]!.trigger('paste', { clipboardData: { getData: () => 'Ali\t7\r\nSara\tA\r\nHamza\tnine\r\n' } })
    await wrapper.findAll('button').find((item) => item.text().includes('Save'))!.trigger('click')
    await flushPromises()
    // "nine" is not a mark, so Hamza is still to be marked.
    expect(save.mock.lastCall![1].slice(0, 2)).toEqual([{ student_id: 1, present: true, marks: 7 }, { student_id: 2, present: false, marks: null }])
    expect(save.mock.lastCall![1].find((row) => row.student_id === 3)?.marks ?? null).toBeNull()
    wrapper.unmount()
  })

  it('lists quizzes with their class, section and marks', async () => {
    vi.spyOn(api, 'listQuizzes').mockResolvedValue({
      data: [quiz], links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' },
    })
    const router = await setup(['quizzes.index', 'quizresult.index'], '/quizzes')
    const wrapper = mount(QuizzesPage, { global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('Tables 2 to 5')
    expect(wrapper.text()).toContain('Class 1 A')
    expect(wrapper.text()).toContain('1 entered')
    expect(wrapper.text()).toContain('Mathematics')
    expect(wrapper.find(`a[href="/quizzes/${quiz.id}"]`).exists()).toBe(true)
    expect(wrapper.text()).not.toContain('Add a quiz')
  })

  it('enters marks, checks the total and sends absent students', async () => {
    vi.spyOn(api, 'getQuizResults').mockResolvedValue({
      quiz,
      students: [
        { id: 1, name: 'Ali Tariq', gr_no: 'GR-101', present: true, marks: 18 },
        { id: 3, name: 'Hamza Hussain', gr_no: 'GR-103', present: null, marks: null },
      ],
    })
    const save = vi.spyOn(api, 'saveQuizResults').mockImplementation(async () => ({ quiz, students: [] }))
    const router = await setup(['quizresult.index', 'quizresult.create'], `/quizzes/${quiz.id}`)
    const wrapper = mount(QuizMarksPage, { props: { id: quiz.id }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('1 of 2 marked')
    await wrapper.find('[data-row="0"]').setValue('21')
    expect(wrapper.text()).toContain('Out of 20')
    await wrapper.find('[data-row="0"]').setValue('19.5')
    await wrapper.find('[aria-label="Hamza Hussain absent"]').trigger('click')
    await wrapper.findAll('button').find((button) => button.text().includes('Save marks'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(quiz.id, [
      { student_id: 1, present: true, marks: 19.5 },
      { student_id: 3, present: false, marks: null },
    ])
  })
})
