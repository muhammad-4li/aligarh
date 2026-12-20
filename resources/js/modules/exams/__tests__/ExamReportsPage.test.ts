import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import { printUrl } from '../lib'
import ExamReportsPage from '../pages/ExamReportsPage.vue'

describe('ExamReportsPage', () => {
  it('builds print links with several exams', () => {
    expect(printUrl('average-result', { exams: [1, 2], class: 3 })).toBe('/print/exams/average-result?exams%5B%5D=1&exams%5B%5D=2&class=3')
  })

  it('shows only allowed reports and waits for what each needs', async () => {
    setActivePinia(createPinia())
    useAuthStore().me = {
      user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
      school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
      academic_session: null, academic_sessions: [], permissions: ['exam-reports.index', 'exam-reports.tabulation.sheet'],
    }
    vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
      if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never
      return { data: { data: [] } } as never
    })
    vi.spyOn(api, 'listActiveExams').mockResolvedValue([{ id: 7, name: 'First Term Exam' }])
    const wrapper = mount(ExamReportsPage, { global: { plugins: [createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('Tabulation sheet')
    expect(wrapper.text()).not.toContain('Award list')
    expect(wrapper.text()).toContain('Choose a class.')
    expect(wrapper.find('button[disabled]').exists()).toBe(true)
  })
})
