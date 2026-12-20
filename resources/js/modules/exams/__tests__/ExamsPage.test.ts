import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import ExamsPage from '../pages/ExamsPage.vue'

const kinds = [{ id: 1, name: 'Assessment Test' }, { id: 2, name: 'Exam' }]
const exam = { id: 1, name: 'First Term Exam', kind: kinds[1]!, description: null, start_date: '2025-09-01', end_date: '2025-09-10', active: true, has_results: true }

function mountPage(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  return mount(ExamsPage, { global: { plugins: [createHead()] } })
}

describe('ExamsPage', () => {
  it('lists exams and offers only the kinds not used yet', async () => {
    vi.spyOn(api, 'listExams').mockResolvedValue({ exams: [exam], kinds })
    const wrapper = mountPage(['exam.index', 'exam.add', 'exam.edit'])
    await flushPromises()

    expect(wrapper.text()).toContain('First Term Exam')
    expect(wrapper.text()).toContain('Exam · 1 Sep to 10 Sep 2025 · Marks entered')
    expect(wrapper.text()).toContain('Add an exam')
    expect(wrapper.find('[aria-label="Edit First Term Exam"]').exists()).toBe(true)
  })

  it('says when every kind is used', async () => {
    vi.spyOn(api, 'listExams').mockResolvedValue({ exams: [exam, { ...exam, id: 2, name: 'Test 1', kind: kinds[0]! }], kinds })
    const wrapper = mountPage(['exam.index', 'exam.add'])
    await flushPromises()

    expect(wrapper.text()).not.toContain('Add an exam')
    expect(wrapper.text()).toContain('This session has an exam of every kind')
    expect(wrapper.find('[aria-label="Edit First Term Exam"]').exists()).toBe(false)
  })
})
