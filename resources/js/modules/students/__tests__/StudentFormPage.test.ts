import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as enquiryApi from '@/modules/enquiries/api'
import * as api from '../api'
import StudentFormPage from '../pages/StudentFormPage.vue'
import type { StudentProfile } from '../types'

const ali = {
  id: 1, name: 'Ali Tariq', father_name: 'Tariq Mehmood', gr_no: 'C1A-101', gender: 'Male', religion: 'Islam',
  phone: '03001234567', email: null, address: 'Karachi', date_of_birth: '2015-05-05', date_of_birth_in_words: null,
  place_of_birth: 'Karachi', date_of_admission: '2025-04-01', date_of_enrolled: '2025-04-01', receipt_no: '12', last_school: null,
  seeking_class: null, class: { id: 1, name: 'Class 1' }, section: { id: 1, name: 'A' }, active: true, date_of_leaving: null,
  cause_of_leaving: null, photo_url: null,
  guardian: { id: 1, name: 'Tariq Mehmood', relation: 'Father', phone: null, email: null, profession: null, siblings: [] },
  certificates: [], has_parent_interview: false,
} as StudentProfile

const lookups = {
  '/lookups/classes': [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [{ id: 1, name: 'A', gr_part: 'A' }] }],
  '/lookups/guardians': [{ id: 1, name: 'Tariq Mehmood', phone: '03000000000', email: null }],
}

async function mountPage(permissions: string[], id?: number, query = '') {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => ({ data: { data: lookups[url as keyof typeof lookups] ?? [] } }) as never)
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/students', name: 'students', component: { template: '<p />' } },
      { path: '/students/:id', name: 'student', component: { template: '<p>profile</p>' } },
      { path: '/students/new', name: 'student-new', component: StudentFormPage },
      { path: '/enquiries', name: 'enquiries', component: { template: '<p />' } },
    ],
  })
  await router.push(`/students/new${query}`)
  const wrapper = mount(StudentFormPage, { props: id ? { id } : {}, global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}

describe('StudentFormPage', () => {
  it('stops admitting when the school is full', async () => {
    vi.spyOn(api, 'getAdmissionInfo').mockResolvedValue({ capacity: 4, studying: 4, places_left: 0 })
    const { wrapper } = await mountPage(['students.add'])

    expect(wrapper.text()).toContain('The school is full')
    const save = wrapper.findAll('button').find((button) => button.text().includes('Admit student'))!
    expect(save.attributes('disabled')).toBeDefined()
  })

  it('shows what is missing and adds up the monthly fee', async () => {
    vi.spyOn(api, 'getAdmissionInfo').mockResolvedValue({ capacity: null, studying: 4, places_left: null })
    const admit = vi.spyOn(api, 'admitStudent')
    const { wrapper } = await mountPage(['students.add'])

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    await vi.waitFor(() => expect(wrapper.text()).toContain("Enter the student's name."))
    expect(wrapper.text()).toContain('Choose the guardian, or add a new one.')
    expect(wrapper.text()).toContain('Enter the GR number.')
    expect(admit).not.toHaveBeenCalled()

    const money = wrapper.findAll('input.text-right')
    await money[0]!.setValue('3000')
    await money[1]!.setValue('500')
    expect(wrapper.text()).toContain('Rs 2,500')
  })

  it('saves edits without fees, and without the class when the user may not change it', async () => {
    vi.spyOn(api, 'getStudent').mockResolvedValue(ali)
    const update = vi.spyOn(api, 'updateStudent').mockResolvedValue({ ...ali, name: 'Ali Tariq Khan' })
    const { wrapper, router } = await mountPage(['students.edit', 'students.profile'], 1)

    expect(wrapper.text()).not.toContain('Monthly total')
    expect(wrapper.text()).toContain('You may not change the class')
    const name = wrapper.find<HTMLInputElement>('input[autocomplete="off"]')
    expect(name.element.value).toBe('Ali Tariq')
    await name.setValue('Ali Tariq Khan')

    await wrapper.find('form').trigger('submit')
    await vi.waitFor(() => expect(update).toHaveBeenCalled())
    const payload = update.mock.calls[0]![1]
    expect(payload).toMatchObject({ name: 'Ali Tariq Khan', gr_no: 'C1A-101', guardian_id: 1, gender: 'Male' })
    expect(payload).not.toHaveProperty('class_id')
    expect(payload).not.toHaveProperty('tuition_fee')
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('student'))
  })

  it('fills in the form from an admission enquiry and links it', async () => {
    vi.spyOn(api, 'getAdmissionInfo').mockResolvedValue({ capacity: null, studying: 4, places_left: null })
    vi.spyOn(enquiryApi, 'getEnquiry').mockResolvedValue({
      id: 7, name: 'Ayesha Khan', father_name: 'Imran Khan', gender: 'Female', class: { id: 1, name: 'Class 1' },
      phone: '03219876543', email: null, date_of_visiting: '2025-10-18', date_of_birth: '2018-03-01', place_of_birth: null,
      religion: null, address: null, last_school: 'Little Stars', seeking_class: null, remarks: null, student: null,
    })
    const { wrapper } = await mountPage(['students.create.visitor'], undefined, '?enquiry=7')

    expect(wrapper.text()).toContain('Admitting from the enquiry of 18 Oct 2025')
    expect(wrapper.text()).not.toContain('Start from an admission enquiry')
    expect(wrapper.find<HTMLInputElement>('input[autocomplete="off"]').element.value).toBe('Ayesha Khan')
  })

  it("starts a new admission with the school's default fees", async () => {
    vi.spyOn(api, 'getAdmissionInfo').mockResolvedValue({
      capacity: null, studying: 4, places_left: null,
      default_fees: { tuition_fee: 4200, late_fee: 300, additional_fees: [{ name: 'Admission Fee', amount: 9000, one_time: true, active: true }] },
    })
    const { wrapper } = await mountPage(['students.add'])
    expect(wrapper.text()).toContain('4,200')
    expect(wrapper.findAll<HTMLInputElement>('input').some((input) => input.element.value === 'Admission Fee')).toBe(true)
  })

  it('asks users who may only admit from enquiries to start from one', async () => {
    vi.spyOn(api, 'getAdmissionInfo').mockResolvedValue({ capacity: null, studying: 4, places_left: null })
    const { wrapper } = await mountPage(['students.create.visitor'])
    expect(wrapper.text()).toContain('Start from an admission enquiry')
  })
})
