import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { TooltipProvider } from 'reka-ui'
import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { formatDate, setDisplayFormats } from '@/lib/dates'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import SettingsPage from '../pages/SettingsPage.vue'
import type { SchoolSettings } from '../types'

const settings = (): SchoolSettings => ({
  general: {
    name: 'Demo School', title: 'DS', address: 'Karachi', contact_name: null, contact_no: null, contact_email: null,
    bank_name: 'Meezan', bank_address: 'Clifton', bank_account_no: '0101', chalan_term_and_Condition: null,
    show_chalan_terms: false, show_bank_copy: true, show_chalan_barcode: false, percentage_decimal_places: 2, logo_url: null,
  },
  plan: { student_capacity: 500, validity: '2030-01-01', available_sms: 1000, sms_validity: '2030-01-01' },
  integrations: {
    smtp: { mailer: 'smtp', host: null, port: null, from_address: null, username: null, encryption: null, has_password: false },
    sms: { provider: 'lifetimesms', url: 'https://sms.test/send', sender: 'Aligarh', has_api_token: true, has_api_secret: true },
    whatsapp: { provider: null, url: null, phone_id: null, type: null, has_api_token: false },
  },
  alerts: [{ id: 4, name: 'send_msg', label: 'Messages', mail: false, sms: true, whatsapp: false }],
  invoices: [{ id: 1, month: '2025-09', amount: '5000.00', status: 'paid', paid_on: '2025-09-05' }],
})

async function setup(permissions: string[], query = '') {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/settings', name: 'settings', component: SettingsPage }] })
  await router.push(`/settings${query}`)
  const App = defineComponent({ setup: () => () => h(TooltipProvider, null, () => h(RouterView)) })
  const wrapper = mount(App, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  return { router, wrapper }
}

const button = (wrapper: ReturnType<typeof mount>, text: string) => wrapper.findAll('button').find((item) => item.text().includes(text))!

describe('System settings', () => {
  it('saves the date and time format and every date on screen follows it at once', async () => {
    vi.spyOn(api, 'getSettings').mockResolvedValue({ ...settings(), display: { date_format: 'D MMM YYYY', time_format: 'h:mm A' } })
    const save = vi.spyOn(api, 'saveDisplaySettings').mockResolvedValue({ ...settings(), display: { date_format: 'DD/MM/YYYY', time_format: 'HH:mm' } })
    const { wrapper } = await setup(['system-setting.index', 'system-setting.update'], '?tab=display')
    const form = wrapper.findComponent({ name: 'DisplaySettingsForm' })
    const date = form.findComponent({ name: 'Select' })
    const time = form.findComponent({ name: 'ChoiceGroup' })
    date!.vm.$emit('update:modelValue', 'DD/MM/YYYY')
    time!.vm.$emit('update:modelValue', 'HH:mm')
    await flushPromises()
    await button(wrapper, 'Save formats').trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith({ date_format: 'DD/MM/YYYY', time_format: 'HH:mm' })
    expect(formatDate('2025-10-14')).toBe('14/10/2025')
    expect(useAuthStore().school?.date_format).toBe('DD/MM/YYYY')
    wrapper.unmount()
    setDisplayFormats(null, null)
  })

  it('never shows a saved secret and keeps it when the field is left empty', async () => {
    vi.spyOn(api, 'getSettings').mockResolvedValue(settings())
    const save = vi.spyOn(api, 'saveIntegrations').mockResolvedValue(settings())
    const { wrapper } = await setup(['system-setting.index', 'system-setting.update'], '?tab=connections')

    expect(wrapper.text()).toContain('Saved. Leave empty to keep it.')
    const sender = wrapper.findAll('input').find((input) => (input.element as HTMLInputElement).value === 'Aligarh')!
    await sender.setValue('AligarhSch')
    await button(wrapper, 'Save connections').trigger('click')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(expect.objectContaining({
      sms: { provider: 'lifetimesms', url: 'https://sms.test/send', api_token: null, api_secret: null, sender: 'AligarhSch' },
    }))
    wrapper.unmount()
  })

  it('saves the school details and asks before leaving a tab with changes', async () => {
    vi.spyOn(api, 'getSettings').mockResolvedValue(settings())
    const save = vi.spyOn(api, 'saveGeneralSettings').mockImplementation(async (input) => ({ ...settings(), general: { ...input, logo_url: null } }))
    const { wrapper, router } = await setup(['system-setting.index', 'system-setting.update'])

    const name = wrapper.findAll('input').find((input) => (input.element as HTMLInputElement).value === 'Demo School')!
    await name.setValue('Aligarh Grammar School')
    const tabs = wrapper.findAll('[role="tab"]')
    expect(tabs.map((tab) => tab.text())).toEqual(['School', 'Dates and times', 'Connections', 'Performance', 'Plan and bills'])
    await tabs[1]!.trigger('mousedown', { button: 0 })
    await flushPromises()
    expect(confirmState.open).toBe(true)
    settleConfirm(false)
    await flushPromises()
    expect(router.currentRoute.value.query.tab).toBeUndefined()

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(expect.objectContaining({ name: 'Aligarh Grammar School', bank_account_no: '0101', show_bank_copy: true }))
    await wrapper.findAll('[role="tab"]')[4]!.trigger('mousedown', { button: 0 })
    await flushPromises()
    expect(confirmState.open).toBe(false)
    expect(router.currentRoute.value.query.tab).toBe('plan')
    expect(wrapper.text()).toContain('5,000')
    wrapper.unmount()
  })

  it('warns that switching off a module takes it from the roles', async () => {
    vi.spyOn(api, 'getSettings').mockResolvedValue(settings())
    vi.spyOn(api, 'getModuleSettings').mockResolvedValue({
      groups: [{ module: 'library', permissions: [{ name: 'library.index', label: 'Library View' }, { name: 'library.add', label: 'Library Add' }] }],
      allowed: ['library.index', 'library.add'],
    })
    const save = vi.spyOn(api, 'saveModuleSettings').mockResolvedValue({ groups: [], allowed: [] })
    const { wrapper } = await setup(['system-setting.index', 'system-setting.module.permissions'], '?tab=modules')

    expect(wrapper.text()).toContain('2 switched on')
    wrapper.findAllComponents({ name: 'Checkbox' })[0]!.vm.$emit('update:modelValue', false)
    await flushPromises()
    await button(wrapper, 'Save modules').trigger('click')
    await flushPromises()
    expect(confirmState.title).toBe('Switch off 2 permissions?')
    settleConfirm(true)
    await flushPromises()
    expect(save).toHaveBeenCalledWith([])
    wrapper.unmount()
  })
})
