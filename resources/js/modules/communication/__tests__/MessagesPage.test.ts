import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { http } from '@/lib/http'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import MessageLogPage from '../pages/MessageLogPage.vue'
import MessagesPage from '../pages/MessagesPage.vue'
import NotificationsPage from '../pages/NotificationsPage.vue'

const setup = { channels: { sms: true, mail: false, whatsapp: false }, tokens: { students: ['student_name', 'class_name'], guardians: ['guardian_name'], teachers: ['teacher_name'], employees: ['employee_name'] } }
const page = (data: unknown[]) => ({ data, meta: { current_page: 1, last_page: 1, per_page: 25, total: data.length, from: 1, to: data.length, path: '' }, links: { first: null, last: null, prev: null, next: null } })

async function prepare(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => {
    if (url === '/lookups/classes') return { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: 'C1', sections: [] }] } } as never
    return { data: { data: [] } } as never
  })
  const stub = { template: '<p />' }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: stub }, { path: '/messages', name: 'messages', component: stub }, { path: '/messages/log', name: 'message-log', component: stub }] })
  await router.push('/')
  return router
}

describe('Messages', () => {
  it('shows how the message reads, asks, then sends it to the class', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    vi.spyOn(api, 'getMessageSetup').mockResolvedValue(setup)
    const preview = vi.spyOn(api, 'previewMessage').mockResolvedValue({ recipients: 2, without_contact: 1, sample: { name: 'Ali Tariq', message: 'Ali Tariq has a test.' } })
    const send = vi.spyOn(api, 'sendMessage').mockResolvedValue({ queued: 2, without_contact: 1 })
    const router = await prepare(['msg-notifications.index', 'msg-notifications.send'])
    const wrapper = mount(MessagesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('Messages go by SMS.')
    expect(wrapper.text()).toContain('Choose a class.')
    // Pick the class through the component's state, as Reka's select opens in a portal.
    const select = wrapper.findAllComponents({ name: 'Select' }).find((item) => item.props('id') === 'message-class')!
    select.vm.$emit('update:modelValue', 1)
    await wrapper.find('textarea').setValue('{student_name} has a test.')
    await vi.advanceTimersByTimeAsync(400)
    await flushPromises()

    expect(preview).toHaveBeenLastCalledWith({ audience: 'students', class_id: 1, person_id: null, message: '{student_name} has a test.' })
    expect(wrapper.text()).toContain('2 people get this message.')
    expect(wrapper.text()).toContain('1 left out: no phone or email saved.')
    expect(wrapper.text()).toContain('Ali Tariq has a test.')

    await wrapper.findAll('button').find((button) => button.text().includes('Send message'))!.trigger('click')
    await flushPromises()
    expect(confirmState.title).toBe('Send this message to 2 people?')
    settleConfirm(true)
    await flushPromises()
    expect(send).toHaveBeenCalledWith({ audience: 'students', class_id: 1, person_id: null, message: '{student_name} has a test.' })
    vi.useRealTimers()
    wrapper.unmount()
  })

  it('warns when no way of sending is on', async () => {
    vi.spyOn(api, 'getMessageSetup').mockResolvedValue({ ...setup, channels: { sms: false, mail: false, whatsapp: false } })
    vi.spyOn(api, 'previewMessage').mockResolvedValue({ recipients: 0, without_contact: 0, sample: null })
    const router = await prepare(['msg-notifications.index', 'msg-notifications.send'])
    const wrapper = mount(MessagesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('No way of sending is turned on')
    wrapper.unmount()
  })

  it('lists what was sent and whether it went', async () => {
    vi.spyOn(api, 'listMessageLogs').mockResolvedValue(page([{ id: 1, type: 'sms', to: '03222222222', message: 'Hi', sent: false, status_code: 400, detail: 'Invalid number', sent_at: '2025-10-20T10:00:00+05:00', sent_by: 'admin' }]) as never)
    const history = vi.spyOn(api, 'listSmsHistory')
    const router = await prepare(['msg-notifications.msg.log'])
    const wrapper = mount(MessageLogPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('Not sent')
    expect(wrapper.text()).toContain('Invalid number')
    expect(wrapper.text()).not.toContain('Older SMS')
    expect(history).not.toHaveBeenCalled()
    wrapper.unmount()
  })

  it('marks notifications as read', async () => {
    vi.spyOn(api, 'listNotifications').mockImplementation(async () => {
      api.unreadNotifications.value = 1
      return page([{ id: 5, text: 'A new admission enquiry', link: null, read: false, created_at: '2025-10-20T10:00:00+05:00' }]) as never
    })
    const read = vi.spyOn(api, 'readNotification').mockResolvedValue()
    const router = await prepare([])
    const wrapper = mount(NotificationsPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('Unread (1)')
    await wrapper.find('li button').trigger('click')
    await flushPromises()
    expect(read).toHaveBeenCalledWith(5)
    expect(api.unreadNotifications.value).toBe(0)
    wrapper.unmount()
  })
})
