import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import StudentProfilePage from '../pages/StudentProfilePage.vue'
import type { StudentProfile } from '../types'

const ali: StudentProfile = {
  id: 1, name: 'Ali Tariq', father_name: 'Tariq Mehmood', gr_no: 'GR-101', gender: 'Male', religion: 'Islam',
  phone: '03001234567', email: null, address: 'Karachi', date_of_birth: '2015-05-05', date_of_birth_in_words: 'Tuesday 5th of May 2015',
  place_of_birth: 'Karachi', date_of_admission: '2025-04-01', date_of_enrolled: '2025-04-01', receipt_no: '12', last_school: null,
  seeking_class: 'Class 1', class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' }, active: true, date_of_leaving: null,
  cause_of_leaving: null, photo_url: null,
  guardian: { id: 1, name: 'Tariq Mehmood', relation: 'Father', phone: '03000000000', email: null, profession: 'Teacher', siblings: [{ id: 2, name: 'Sara Tariq', gr_no: 'GR-102', class: 'Class 2', active: true }] },
  certificates: [], has_parent_interview: false,
  fees: { tuition_fee: '3000.00', discount: '500.00', monthly_fee: '2500.00', late_fee: '200.00', additional: [] },
}

async function mountPage(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/students', name: 'students', component: { template: '<p />' } },
      { path: '/students/:id', name: 'student', component: StudentProfilePage },
    ],
  })
  await router.push('/students/1')
  const wrapper = mount(StudentProfilePage, { props: { id: 1 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return wrapper
}

describe('StudentProfilePage', () => {
  it('shows the student, guardian, siblings and the fee breakdown', async () => {
    vi.spyOn(api, 'getStudent').mockResolvedValue(ali)
    vi.spyOn(api, 'listInvoices').mockResolvedValue([])
    const wrapper = await mountPage(['students.profile', 'fee.index'])

    const text = wrapper.text()
    expect(text).toContain('Ali Tariq')
    expect(text).toContain('GR GR-101 · Class 1 A')
    expect(text).toContain('Studying')
    expect(text).toContain('Sara Tariq')
    expect(text).toContain('Rs 2,500')
    expect(text).toContain('No invoices yet')
    expect(wrapper.find('a[href="/students/2"]').exists()).toBe(true)
  })

  it('shows "Left school" only to users who may record it', async () => {
    vi.spyOn(api, 'getStudent').mockResolvedValue({ ...ali, fees: undefined })
    const withoutLeave = await mountPage(['students.profile'])
    expect(withoutLeave.text()).not.toContain('Left school')
    expect(withoutLeave.text()).not.toContain('Monthly fee')
    withoutLeave.unmount()

    const withLeave = await mountPage(['students.profile', 'students.leave'])
    expect(withLeave.text()).toContain('Left school')
  })

  it('records leaving and shows the student as left', async () => {
    vi.spyOn(api, 'getStudent').mockResolvedValue(ali)
    const leave = vi.spyOn(api, 'recordLeaving').mockResolvedValue({ ...ali, active: false, date_of_leaving: '2025-10-15', cause_of_leaving: 'Moved' })
    const wrapper = await mountPage(['students.profile', 'students.leave'])

    await wrapper.findAll('button').find((b) => b.text().includes('Left school'))!.trigger('click')
    await flushPromises()
    const form = document.body.querySelector<HTMLFormElement>('#leave-form')!
    const textarea = form.querySelector('textarea')!
    textarea.value = 'Moved'
    textarea.dispatchEvent(new Event('input'))
    form.dispatchEvent(new Event('submit', { cancelable: true }))

    await vi.waitFor(() => expect(leave).toHaveBeenCalledWith(1, expect.objectContaining({ cause_of_leaving: 'Moved' })))
    await vi.waitFor(() => expect(wrapper.text()).toContain('Left on 15 Oct 2025'))
  })

  it('says when the student does not exist', async () => {
    vi.spyOn(api, 'getStudent').mockRejectedValue(new ApiError('We could not find what you were looking for.', 404))
    const wrapper = await mountPage(['students.profile'])
    expect(wrapper.text()).toContain('Student not found')
  })
})
