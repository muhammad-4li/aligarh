import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import ActingForBar from '@/components/app/ActingForBar.vue'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import RoleFormPage from '../pages/RoleFormPage.vue'
import UsersPage from '../pages/UsersPage.vue'
import type { StaffUserOptions } from '../types'

const options: StaffUserOptions = {
  roles: [{ id: 2, name: 'Admin' }, { id: 4, name: 'Teacher' }],
  sessions: [{ id: 1, title: '2025-2026' }],
  teachers: [{ id: 1, name: 'Ayesha Siddiqui', email: 'ayesha@demo.test' }],
  employees: [],
}

async function setup(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const stub = { template: '<p />' }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: stub }, { path: '/roles', name: 'roles', component: stub }, { path: '/roles/:id', name: 'role', component: stub }] })
  await router.push('/')
  return router
}

describe('Users and roles', () => {
  it('gives a teacher a sign-in with a suggested name and email', async () => {
    vi.spyOn(api, 'listUsers').mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, per_page: 25, total: 0, from: null, to: null, path: '' }, links: { first: null, last: null, prev: null, next: null } })
    vi.spyOn(api, 'getUserOptions').mockResolvedValue(options)
    const add = vi.spyOn(api, 'addUser').mockResolvedValue({ id: 3, name: 'ayesha', email: 'ayesha@demo.test', type: 'teacher', person: { id: 1, name: 'Ayesha Siddiqui' }, role: { id: 4, name: 'Teacher' }, active: true, allow_session: [1] })
    const router = await setup(['users.index', 'users.create'])
    const wrapper = mount(UsersPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    await wrapper.findAll('button').find((button) => button.text().includes('Give someone a sign-in'))!.trigger('click')
    await flushPromises()
    const dialog = wrapper.findComponent({ name: 'UserFormDialog' })
    dialog.findAllComponents({ name: 'Combobox' })[0]!.vm.$emit('update:modelValue', 1)
    await flushPromises()
    expect((document.querySelector('#user-name') as HTMLInputElement).value).toBe('ayesha')
    expect((document.querySelector('#user-email') as HTMLInputElement).value).toBe('ayesha@demo.test')

    for (const [selector, value] of [['#user-password', 'secret12'], ['#user-password-again', 'secret12']] as const) {
      const input = document.querySelector<HTMLInputElement>(selector)!
      input.value = value
      input.dispatchEvent(new Event('input'))
    }
    dialog.findAllComponents({ name: 'Select' }).find((item) => item.props('id') === 'user-role')!.vm.$emit('update:modelValue', 4)
    await flushPromises()
    document.querySelector<HTMLFormElement>('#user-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await flushPromises()
    expect(add).toHaveBeenCalledWith({ type: 'teacher', person_id: 1, name: 'ayesha', email: 'ayesha@demo.test', password: 'secret12', password_confirmation: 'secret12', active: true, role_id: 4, allow_session: [1] })
    wrapper.unmount()
  })

  it('shows what a ticked permission brings with it and saves the role', async () => {
    vi.spyOn(api, 'getPermissionCatalogue').mockResolvedValue([
      { module: 'Vendors & Items', permissions: [{ name: 'vendors.index', label: 'Vendors View', needs: [] }, { name: 'vendors.edit', label: 'Vendors Edit', needs: ['vendors.index'] }] },
    ])
    vi.spyOn(api, 'getRole').mockResolvedValue({ id: 3, name: 'Employee', users: 2, permissions: [] })
    const save = vi.spyOn(api, 'saveRole').mockResolvedValue({ id: 3, name: 'Employee', users: 2, permissions: ['vendors.edit', 'vendors.index'] })
    const router = await setup(['roles.index', 'roles.edit'])
    const wrapper = mount(RoleFormPage, { props: { id: 3 }, global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(wrapper.text()).toContain('2 people have this role.')
    const boxes = wrapper.findAllComponents({ name: 'Checkbox' })
    boxes[2]!.vm.$emit('update:modelValue', true)
    await flushPromises()
    expect(wrapper.text()).toContain('Included')
    expect(wrapper.text()).toContain('2 permissions')
    await wrapper.findAll('button').find((button) => button.text().includes('Save role'))!.trigger('click')
    await flushPromises()
    expect(save).toHaveBeenCalledWith(3, { permissions: ['vendors.edit'] })
    wrapper.unmount()
  })

  it('logs in as another user after asking, and the bar brings them back', async () => {
    vi.spyOn(api, 'listUsers').mockResolvedValue({
      data: [{ id: 3, name: 'ayesha', email: 'ayesha@demo.test', type: 'teacher', person: { id: 1, name: 'Ayesha Siddiqui' }, role: { id: 4, name: 'Teacher' }, active: true, allow_session: [1] }],
      meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' }, links: { first: null, last: null, prev: null, next: null },
    })
    const loginAs = vi.spyOn(api, 'loginAs').mockResolvedValue()
    const back = vi.spyOn(api, 'backToMyAccount').mockResolvedValue()
    const assign = vi.fn()
    vi.stubGlobal('location', { ...window.location, assign })
    const router = await setup(['users.index', 'users.login.as'])
    const wrapper = mount(UsersPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    await wrapper.find('button[aria-label="Log in as ayesha"]').trigger('click')
    await flushPromises()
    expect(confirmState.title).toBe('Log in as ayesha?')
    settleConfirm(true)
    await flushPromises()
    expect(loginAs).toHaveBeenCalledWith(3)
    expect(assign).toHaveBeenCalledWith('/app/')
    wrapper.unmount()

    useAuthStore().me = { ...useAuthStore().me!, user: { id: 3, name: 'ayesha', email: 'ayesha@demo.test', type: 'teacher', is_developer: false }, acting_for: { id: 1, name: 'admin' } }
    const bar = mount(ActingForBar, { attachTo: document.body })
    expect(bar.text()).toContain('You are working as ayesha, logged in by admin.')
    await bar.find('button').trigger('click')
    await flushPromises()
    expect(back).toHaveBeenCalled()
    expect(assign).toHaveBeenCalledWith('/app/users')
    bar.unmount()
    vi.unstubAllGlobals()
  })
})
