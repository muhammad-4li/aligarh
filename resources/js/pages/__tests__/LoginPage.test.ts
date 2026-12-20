import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { ApiError } from '@/lib/errors'
import { http } from '@/lib/http'
import LoginPage from '../auth/LoginPage.vue'

async function mountLogin() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/login', name: 'login', component: LoginPage },
      { path: '/forgot-password', name: 'forgot-password', component: { template: '<p />' } },
      { path: '/', name: 'dashboard', component: { template: '<p>home</p>' } },
      { path: '/fees', name: 'fees', component: { template: '<p>fees</p>' } },
    ],
  })
  await router.push('/login?redirect=/fees')
  const wrapper = mount(LoginPage, { global: { plugins: [createPinia(), router] }, attachTo: document.body })
  return { wrapper, router }
}

describe('LoginPage', () => {
  it('checks empty fields in the browser before calling the server', async () => {
    const post = vi.spyOn(http, 'post')
    const { wrapper } = await mountLogin()

    await wrapper.get('form').trigger('submit')
    await flushPromises()

    await vi.waitFor(() => expect(wrapper.text()).toContain('Enter your user name or email.'))
    expect(wrapper.text()).toContain('Enter your password.')
    expect(post).not.toHaveBeenCalled()
  })

  it('shows the server message under the field', async () => {
    vi.spyOn(http, 'post').mockRejectedValue(new ApiError('Some fields need attention.', 422, { login: 'These credentials do not match our records.' }))
    const { wrapper } = await mountLogin()

    await wrapper.get('input[autocomplete="username"]').setValue('admin')
    await wrapper.get('input[autocomplete="current-password"]').setValue('wrong')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    await vi.waitFor(() => expect(wrapper.text()).toContain('These credentials do not match our records.'))
  })

  it('goes back to the page that asked for sign-in', async () => {
    vi.spyOn(http, 'post').mockResolvedValue({
      data: { data: { user: { id: 1, name: 'admin' }, school: {}, academic_session: null, academic_sessions: [], permissions: [] } },
    })
    const { wrapper, router } = await mountLogin()

    await wrapper.get('input[autocomplete="username"]').setValue('admin')
    await wrapper.get('input[autocomplete="current-password"]').setValue('123456')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/fees'))
  })
})
