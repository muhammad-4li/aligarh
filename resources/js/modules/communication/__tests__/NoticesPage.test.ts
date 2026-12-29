import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { useAuthStore } from '@/stores/auth'
import BooksPage from '@/modules/library/pages/BooksPage.vue'
import * as libraryApi from '@/modules/library/api'
import * as api from '../api'
import NoticesPage from '../pages/NoticesPage.vue'
import type { Notice } from '../types'

const ptm: Notice = { id: 1, title: 'Parent-teacher meeting', notice: 'PTM on Saturday at 10 AM.', till_date: '2099-10-27', running: true, posted_on: '2025-10-20', posted_by: 'admin' }

async function setup(permissions: string[]) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<p />' } }, { path: '/library/import', name: 'import-books', component: { template: '<p />' } }] })
  await router.push('/')
  return router
}

describe('Notice board and library', () => {
  it('lists notices, puts one up and takes one down after asking', async () => {
    const list = vi.spyOn(api, 'listNotices').mockResolvedValue([ptm])
    const add = vi.spyOn(api, 'addNotice').mockResolvedValue({ ...ptm, id: 2, title: 'Winter uniform' })
    const remove = vi.spyOn(api, 'deleteNotice').mockResolvedValue()
    const router = await setup(['noticeboard.index', 'noticeboard.create', 'noticeboard.delete'])
    const wrapper = mount(NoticesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()

    expect(list).toHaveBeenCalledWith('running')
    expect(wrapper.text()).toContain('PTM on Saturday at 10 AM.')
    expect(wrapper.text()).toContain('Until 27 Oct 2099')

    await wrapper.findAll('button').find((button) => button.text().includes('Put up a notice'))!.trigger('click')
    await flushPromises()
    const [title] = document.querySelectorAll<HTMLInputElement>('#notice-form input')
    title!.value = 'Winter uniform'
    title!.dispatchEvent(new Event('input'))
    const text = document.querySelector<HTMLTextAreaElement>('#notice-form textarea')!
    text.value = 'From 1 November.'
    text.dispatchEvent(new Event('input'))
    document.querySelector<HTMLFormElement>('#notice-form')!.dispatchEvent(new Event('submit', { cancelable: true }))
    await vi.waitFor(() => expect(add).toHaveBeenCalled())
    expect(add.mock.calls[0]![0]).toMatchObject({ title: 'Winter uniform', notice: 'From 1 November.' })

    await wrapper.find('button[aria-label="Take down Parent-teacher meeting"]').trigger('click')
    expect(confirmState.title).toBe('Take down "Parent-teacher meeting"?')
    settleConfirm(true)
    await flushPromises()
    expect(remove).toHaveBeenCalledWith(1)
    wrapper.unmount()
  })

  it('shows notices without changes to someone who may only read them', async () => {
    vi.spyOn(api, 'listNotices').mockResolvedValue([ptm])
    const router = await setup(['noticeboard.index'])
    const wrapper = mount(NoticesPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).not.toContain('Put up a notice')
    expect(wrapper.find('button[aria-label="Take down Parent-teacher meeting"]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('lists library books with their copies', async () => {
    vi.spyOn(libraryApi, 'listBooks').mockImplementation(async () => {
      libraryApi.totalCopies.value = 5
      return { data: [{ id: 1, title: 'Oxford English Grammar', author: 'Oxford', edition: null, publisher: null, description: null, qty: 5, rate: '850.00' }], meta: { current_page: 1, last_page: 1, per_page: 25, total: 1, from: 1, to: 1, path: '' }, links: { first: null, last: null, prev: null, next: null } }
    })
    const router = await setup(['library.index', 'library.add'])
    const wrapper = mount(BooksPage, { global: { plugins: [router, createHead()] }, attachTo: document.body })
    await flushPromises()
    expect(wrapper.text()).toContain('1 book, 5 copies in all')
    expect(wrapper.text()).toContain('Oxford English Grammar')
    expect(wrapper.text()).toContain('Add a book')
    wrapper.unmount()
  })
})
