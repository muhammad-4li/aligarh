import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import type { Component } from 'vue'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { http } from '@/lib/http'
import ClassFeesPage from '@/modules/fees/pages/ClassFeesPage.vue'
import ClassDetailsPage from '@/modules/students/pages/ClassDetailsPage.vue'

const fee = { tuition_fee: '3000', discount: '0', late_fee: '200', other_fees: '300' }
const detail = { father_name: '', gender: 'Male', date_of_birth: '2015-03-09', phone: '', address: '', religion: '', place_of_birth: '' }

async function open(page: Component, cells: Record<string, string>, address = '/?class=1') {
  setActivePinia(createPinia())
  const sheet = () => ({ data: { data: { class: { id: 1, name: 'Class 1' }, students: [{ id: 1, name: 'Ali Tariq', gr_no: 'GR-101', section: 'A', cells }, { id: 3, name: 'Hamza Hussain', gr_no: null, section: 'B', cells: { ...cells } }] } } })
  vi.spyOn(http, 'get').mockImplementation(async (url: string) => (url === '/lookups/classes' ? { data: { data: [{ id: 1, name: 'Class 1', gr_prefix: '', sections: [] }] } } : sheet()) as never)
  const put = vi.spyOn(http, 'put').mockImplementation(async () => sheet() as never)
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: page }, { path: '/fees', name: 'fees', component: { template: '<p />' } }, { path: '/students', name: 'students', component: { template: '<p />' } }] })
  await router.push(address)
  const wrapper = mount(RouterView, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  const type = async (key: string, text: string) => {
    await wrapper.get(`[data-cell="${key}"]`).setValue(text)
    await wrapper.get(`[data-cell="${key}"]`).trigger('blur')
  }
  const save = async () => {
    await wrapper.findAll('button').find((item) => item.text() === 'Save')!.trigger('click')
    await flushPromises()
  }
  return { wrapper, put, type, save }
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
  vi.restoreAllMocks()
})

describe('Class fees', () => {
  it('works out what is paid each month and sends the changed amounts', async () => {
    const { wrapper, put, type, save } = await open(ClassFeesPage, fee)
    expect(wrapper.text()).toContain('3,300')
    await type('1|tuition_fee', 'Rs 3,500')
    await type('1|discount', '500')
    expect(wrapper.text()).toContain('3,300')
    await type('3|discount', '3301')
    expect(wrapper.text()).toContain('More than the total')
    await type('3|discount', '')
    expect(wrapper.text()).toContain('An amount, or 0')
    await type('3|discount', '0')
    await save()
    expect(put).toHaveBeenCalledWith('/classes/1/fee-sheet', { changes: [
      { row: 1, column: 'tuition_fee', from: '3000', to: '3500' },
      { row: 1, column: 'discount', from: '0', to: '500' },
    ] })
    wrapper.unmount()
  })

  it('asks for a class first', async () => {
    const { wrapper } = await open(ClassFeesPage, fee, '/')
    expect(wrapper.text()).toContain('Choose a class')
    expect(wrapper.find('[data-cell]').exists()).toBe(false)
    wrapper.unmount()
  })
})

describe('Class details', () => {
  it('tidies phones and dates, and an old gap elsewhere in the row does not stop a save', async () => {
    const { wrapper, put, type, save } = await open(ClassDetailsPage, detail)
    await type('1|phone', '300 1234567')
    await type('1|date_of_birth', '03/09/2015')
    await type('3|phone', '0300')
    expect(wrapper.text()).toContain('A mobile number has 11 digits')
    await type('3|phone', '')
    expect(wrapper.text()).not.toContain('Needed')
    await save()
    expect(put).toHaveBeenCalledWith('/classes/1/detail-sheet', { changes: [
      { row: 1, column: 'phone', from: '', to: '03001234567' },
      { row: 1, column: 'date_of_birth', from: '2015-03-09', to: '2015-09-03' },
    ] })
    wrapper.unmount()
  })
})
