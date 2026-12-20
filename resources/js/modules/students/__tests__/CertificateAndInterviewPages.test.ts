import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { TooltipProvider } from 'reka-ui'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import CertificatePage from '../pages/CertificatePage.vue'
import ParentInterviewPage from '../pages/ParentInterviewPage.vue'
import type { ParentInterview, StudentProfile } from '../types'

async function setup(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const stub = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/students', name: 'students', component: stub },
      { path: '/students/:id', name: 'student', component: stub },
      { path: '/students/:id/certificates/new', name: 'certificate-new', component: stub },
      { path: '/certificates/:certificateId', name: 'certificate', component: stub },
      { path: '/students/:id/interview', name: 'student-interview', component: stub },
    ],
  })
  await router.push('/students/1/certificates/new')
  return router
}

/** The app wraps every page in a TooltipProvider; the editor's toolbar needs it. */
const withTooltips = (props: Record<string, unknown>) =>
  defineComponent({ render: () => h(TooltipProvider, null, () => h(CertificatePage, props)) })

const templates = [
  { key: 'transfer_certificate', title: 'Transfer certificate', html: '<p>TRANSFER CERTIFICATE for Ali Tariq</p>' },
  { key: 'character_certificate', title: 'Character certificate', html: '<p>Character: Ali Tariq S/O Tariq</p>' },
]

describe('CertificatePage', () => {
  it('starts from the first template and saves it', async () => {
    vi.spyOn(api, 'getStudent').mockResolvedValue({ id: 1, name: 'Ali Tariq' } as StudentProfile)
    vi.spyOn(api, 'getCertificateTemplates').mockResolvedValue(templates)
    const add = vi.spyOn(api, 'addCertificate').mockResolvedValue({ id: 5, title: 'Transfer certificate', html: templates[0]!.html, student: { id: 1, name: 'Ali Tariq' }, updated_at: '2025-10-20' })
    const router = await setup(['students.certificate.create', 'students.certificate.get'])
    const wrapper = mount(withTooltips({ studentId: 1 }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.find('[role="textbox"]').html()).toContain('TRANSFER CERTIFICATE for Ali Tariq')
    expect(wrapper.find<HTMLInputElement>('input[maxlength="255"]').element.value).toBe('Transfer certificate')

    await wrapper.findAll('button').find((button) => button.text().includes('Save certificate'))!.trigger('click')
    await flushPromises()
    expect(add).toHaveBeenCalledWith(1, { title: 'Transfer certificate', html: templates[0]!.html })
    expect(router.currentRoute.value.fullPath).toBe('/certificates/5')
    wrapper.unmount()
  })

  it('shows a saved certificate read-only to users who may not change it', async () => {
    vi.spyOn(api, 'getCertificate').mockResolvedValue({ id: 5, title: 'Transfer certificate', html: '<p>Saved text</p>', student: { id: 1, name: 'Ali Tariq' }, updated_at: '2025-10-20' })
    const router = await setup(['students.certificate.get'])
    const wrapper = mount(CertificatePage, { props: { certificateId: 5 }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.find('[role="textbox"]').attributes('contenteditable')).toBe('false')
    expect(wrapper.text()).not.toContain('Save changes')
    expect(wrapper.text()).toContain('Print')
  })
})

describe('ParentInterviewPage', () => {
  it('saves the answers, turning "not asked" into empty values', async () => {
    const blank: ParentInterview = {
      saved: false, student: { id: 1, name: 'Ali Tariq', gender: 'Male' },
      father_qualification: null, mother_qualification: null, father_occupation: null, mother_occupation: null,
      other_job_father: null, other_job_mother: null, monthly_income: null, family_structure: null, parents_living: null,
      boys: 0, girls: 0, remarks: null,
      questions: [{ q: 'Any medical history of the child', a: '' }],
      questions_montessori: [{ q: 'Is the child toilet trained?', a: '' }, { q: 'At what time does he go to bed?', a: '' }],
      options: { qualifications: ['Matric', 'Graduate'], family_structures: ['Single', 'Join'], parents_living: ['Living Together'] },
    }
    vi.spyOn(api, 'getInterview').mockResolvedValue(blank)
    const save = vi.spyOn(api, 'saveInterview').mockImplementation(async (_id, payload) => ({ ...blank, ...payload, saved: true }))
    const router = await setup(['students.interview.get', 'students.interview.update.create'])
    const wrapper = mount(ParentInterviewPage, { props: { studentId: 1 }, global: { plugins: [router, createHead()] } })
    await flushPromises()

    expect(wrapper.text()).toContain('Not recorded yet')
    expect(wrapper.text()).toContain('Any medical history of the child')
    const inputs = wrapper.findAll('input')
    const medical = inputs.find((input) => input.attributes('id') && wrapper.find(`label[for="${input.attributes('id')}"]`).text().startsWith('Any medical'))!
    await medical.setValue('None')
    await wrapper.find('input.text-right').setValue('90000')

    await wrapper.findAll('button').find((button) => button.text().includes('Save interview'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(1, expect.objectContaining({ father_qualification: null, monthly_income: 90000, questions: [{ q: 'Any medical history of the child', a: 'None' }] }))
    expect(wrapper.text()).not.toContain('Not recorded yet')
  })
})
