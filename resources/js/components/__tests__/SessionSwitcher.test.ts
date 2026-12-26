import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it } from 'vitest'
import SessionSwitcher from '@/components/app/SessionSwitcher.vue'
import { useAuthStore } from '@/stores/auth'

function signIn() {
  setActivePinia(createPinia())
  const sessions = [
    { id: 1, title: '2019-2020', start: '2019-04-01', end: '2020-03-31' },
    { id: 3, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' },
    { id: 2, title: '2020-2021', start: '2020-04-01', end: '2021-03-31' },
  ]
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: sessions[1]!, academic_sessions: sessions, permissions: ['user-settings.change.session'],
  }
}

describe('SessionSwitcher', () => {
  it('keeps layout classes on the button wrapper, not on the menu, and lists sessions newest first', async () => {
    signIn()
    const wrapper = mount(SessionSwitcher, { attrs: { class: 'hidden sm:flex' }, attachTo: document.body })
    expect(wrapper.classes()).toContain('sm:flex')

    await wrapper.get('button').trigger('keydown', { key: 'Enter' })
    await flushPromises()
    const menu = document.querySelector('[role="menu"]')!
    expect(menu).not.toBeNull()
    expect(menu.className).not.toContain('sm:flex')
    const titles = [...menu.querySelectorAll('[role="menuitem"]')].map((item) => item.querySelector('.font-semibold')?.textContent)
    expect(titles).toEqual(['2025-2026', '2020-2021', '2019-2020'])
    expect(menu.querySelector('[aria-current="true"]')?.textContent).toContain('Working in')
    wrapper.unmount()
  })
})
