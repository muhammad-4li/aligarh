import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import StudentIdCardPage from '../pages/StudentIdCardPage.vue'

describe('StudentIdCardPage', () => {
  it('shows both sides of the card with a QR code and a barcode', async () => {
    setActivePinia(createPinia())
    useAuthStore().me = {
      user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
      school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
      academic_session: null, academic_sessions: [], permissions: ['students.card'],
    }
    vi.spyOn(api, 'getIdCard').mockResolvedValue({
      student: {
        id: 1, name: 'Ali Tariq', father_name: 'Tariq Mehmood', gr_no: 'C1A-101', class: 'Class 1', section: 'A',
        session: '2025-2026', address: 'Karachi', phone: '03000000000', issued_on: '2025-04-01', photo_url: null,
      },
      school: { name: 'Aligarh School', address: 'Gulshan, Karachi', phone: '021 1234567', logo_url: null },
    })
    const stub = { template: '<p />' }
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/students', name: 'students', component: stub }, { path: '/students/:id', name: 'student', component: stub }] })
    await router.push('/students')
    const wrapper = mount(StudentIdCardPage, { props: { studentId: 1 }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('Aligarh School')
    expect(text).toContain('C1A-101')
    expect(text).toContain('Class 1 A')
    expect(text).toContain('1 Apr 2025')
    expect(text).toContain('This student has no photo yet')
    expect(wrapper.findAll('section.id-card')).toHaveLength(2)
    expect(wrapper.find('section[aria-label="Front of the ID card"] svg').exists()).toBe(true)
  })
})
