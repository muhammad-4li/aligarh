import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { TooltipProvider } from 'reka-ui'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, type Component } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import { ALL, filterSetter } from '@/lib/filters'
import { http } from '@/lib/http'
import { refreshClassOptions } from '@/lib/lookups/classes'
import SubjectsPage from '@/modules/academics/pages/SubjectsPage.vue'
import UsersPage from '@/modules/admin/pages/UsersPage.vue'
import LeavePage from '@/modules/attendance/pages/LeavePage.vue'
import MessageLogPage from '@/modules/communication/pages/MessageLogPage.vue'
import EnquiryListPage from '@/modules/enquiries/pages/EnquiryListPage.vue'
import QuizzesPage from '@/modules/exams/pages/QuizzesPage.vue'
import { allItems } from '@/modules/finance/api'
import ExpensesPage from '@/modules/finance/pages/ExpensesPage.vue'
import ItemsPage from '@/modules/finance/pages/ItemsPage.vue'
import VendorsPage from '@/modules/finance/pages/VendorsPage.vue'
import VouchersPage from '@/modules/finance/pages/VouchersPage.vue'
import GuardianListPage from '@/modules/guardians/pages/GuardianListPage.vue'
import BooksPage from '@/modules/library/pages/BooksPage.vue'
import StaffListPage from '@/modules/staff/pages/StaffListPage.vue'
import { useAuthStore } from '@/stores/auth'

/** Every list page with its real API module; only the network is made up. */
const meta = { current_page: 1, last_page: 1, per_page: 25, total: 3, from: 1, to: 3, path: '' }
const answers: Record<string, unknown> = {
  '/lookups/classes': { data: [{ id: 1, name: 'Class 1', gr_prefix: '', sections: [{ id: 7, name: 'A', gr_part: 'A' }] }, { id: 2, name: 'Class 2', gr_prefix: '', sections: [] }] },
  '/lookups/teachers': { data: [{ id: 5, name: 'Ayesha Siddiqui' }] },
  '/lookups/subjects': { data: [{ id: 9, name: 'Mathematics' }] },
  '/users/options': { data: { roles: [], sessions: [{ id: 4, title: '2025-2026' }], teachers: [], employees: [] } },
  '/items': { data: [{ id: 3, name: 'Chalk', category: 'Stationery', qty: 1, location: null, reorder_level: null, low: false }], meta, categories: ['Stationery'], locations: ['Store room'] },
  '/teachers': { data: [], meta, jobs: ['Physics, Chemistry'] },
  '/employees': { data: [], meta, jobs: ['Guard'] },
  '/enquiries': { data: [], meta, schools: ['Little Stars'] },
  '/books': { data: [], meta, copies: 0, authors: ['Oxford'], publishers: ['OUP'] },
  '/expenses': { data: [], meta, total_amount: '0.00' },
}

const everything = [
  'fee.index', 'items.index', 'users.edit', 'msg-notifications.msg.log', 'smsnotifications.history', 'expense.index', 'vouchers.index', 'guardian.index', 'teacher.index',
]
async function open(page: Component, query: string, props: Record<string, unknown> = {}, permissions = everything) {
  setActivePinia(createPinia())
  useAuthStore().me = {
    user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
    school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
    academic_session: null, academic_sessions: [], permissions,
  }
  const get = vi.spyOn(http, 'get').mockImplementation(async (url) => ({ data: answers[url] ?? { data: [], meta } }) as never)
  await refreshClassOptions()
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<p />' } }, { path: '/:any(.*)', component: { template: '<p />' } }] })
  await router.push(`/?${query}`)
  const wrapper = mount(defineComponent({ render: () => h(TooltipProvider, null, () => h(page, props)) }), { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  const tags = () => wrapper.findAll('[aria-label="More filters that are on"] li').map((item) => item.text())
  const lastFilter = (url: string) => (get.mock.calls.filter(([path]) => path === url).at(-1)?.[1] as { params: Record<string, unknown> } | undefined)?.params
  return { wrapper, router, tags, lastFilter }
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})

describe('filterSetter', () => {
  it('keeps the other filters and treats "all" and nothing as off', () => {
    const state = { filters: { a: '1', b: '2', c: '3' } as Record<string, string | undefined> }
    filterSetter(state)({ b: ALL, c: null, d: '4' })
    expect(state.filters).toEqual({ a: '1', b: undefined, c: undefined, d: '4' })
  })
})

describe('More filters on every list', () => {
  const pages: Array<[string, Component, string, string[], string[], Record<string, unknown>?]> = [
    ['guardians', GuardianListPage, 'filter.class_id=1&filter.siblings=1&filter.fee=unpaid&filter.missing=phone', ['Child in: Class 1', 'Two or more children', 'Unpaid fees', 'No phone'], ["Child's class", 'Children studying', 'Latest fee invoice', 'Missing details']],
    ['teachers', StaffListPage, 'filter.job=Physics, Chemistry&filter.class_teacher=0&filter.joined_from=2025-01-01', ['Subject: Physics, Chemistry', 'Not a class teacher', 'Joined: from'], ['Subject', 'Class teacher', 'Joined'], { kind: 'teacher' }],
    ['employees', StaffListPage, 'filter.job=Guard', ['Job: Guard'], ['Job', 'Joined'], { kind: 'employee' }],
    ['quizzes', QuizzesPage, 'filter.class_id=1&filter.section_id=7&filter.subject_id=9&filter.teacher_id=5&filter.marked=0', ['Section: A', 'Mathematics', 'Ayesha Siddiqui', 'Marks: Not entered'], ['Section', 'Subject', 'Teacher', 'Marks']],
    ['enquiries', EnquiryListPage, 'filter.gender=Female&filter.last_school=Little Stars', ['Girls', 'From: Little Stars'], ['Gender', 'Previous school']],
    ['leave', LeavePage, 'filter.class_id=2&filter.from=2025-10-01&filter.to=2025-10-05', ['Between:', 'Class 2'], ['Leave between', "Student's class"]],
    ['expenses', ExpensesPage, 'filter.amount_from=500', ['Amount: from Rs 500'], ['Amount']],
    ['vouchers', VouchersPage, 'filter.item_id=3&filter.amount_to=900', ['Item: Chalk', 'Amount: up to Rs 900'], ['Item bought', 'Amount']],
    ['items', ItemsPage, 'filter.location=Store room', ['Kept in: Store room'], ['Kept in']],
    ['books', BooksPage, 'filter.author=Oxford&filter.publisher=OUP&filter.price_from=100&filter.price_to=200', ['Author: Oxford', 'Publisher: OUP', 'Price: Rs 100 to Rs 200'], ['Author', 'Publisher', 'Price']],
    ['vendors', VendorsPage, 'filter.vouchers=0&filter.missing=phone', ['No vouchers yet', 'No phone'], ['Vouchers', 'Missing details']],
    ['users', UsersPage, 'filter.session_id=4', ['May open: 2025-2026'], ['May open session']],
  ]

  it.each(pages)('%s: shows a tag for each filter in the address, has its fields and clears them', async (_name, page, query, labels, fields, props) => {
    const { wrapper, router, tags } = await open(page, query, props)
    expect(tags()).toHaveLength(labels.length)
    labels.forEach((label, index) => expect(tags()[index]).toContain(label))

    await wrapper.findAll('button').find((button) => button.text().startsWith('More filters'))!.trigger('click')
    await flushPromises()
    const panel = wrapper.get('[role="group"][aria-label="More filters"]')
    const names = panel.findAll('label').map((label) => label.text())
    fields.forEach((field) => expect(names).toContain(field))

    await wrapper.findAll('button').find((button) => button.text() === 'Clear')!.trigger('click')
    await wrapper.findAll('button').find((button) => button.text().startsWith('Fewer filters'))!.trigger('click')
    await flushPromises()
    expect(tags()).toEqual([])
    expect(router.currentRoute.value.query).toEqual({})
    wrapper.unmount()
  })

  it('does not offer the fee filter to those who do not see fees', async () => {
    const { wrapper, tags } = await open(GuardianListPage, 'filter.fee=unpaid', {}, ['guardian.index'])
    expect(tags()).toEqual([])
    await wrapper.findAll('button').find((button) => button.text().startsWith('More filters'))!.trigger('click')
    await flushPromises()
    expect(wrapper.get('[role="group"][aria-label="More filters"]').text()).not.toContain('Latest fee invoice')
    wrapper.unmount()
  })

  it('has dates on the message log', async () => {
    const { wrapper, lastFilter } = await open(MessageLogPage, 'filter.from=2025-10-01&filter.to=2025-10-05')
    expect(wrapper.find('button[aria-label^="Sent"]').exists()).toBe(true)
    expect(JSON.stringify(lastFilter('/message-logs'))).toContain('2025-10-05')
    wrapper.unmount()
  })
})

describe('Subjects', () => {
  const subject = (id: number, class_id: number, name: string, more: object) => ({ id, class_id, name, book: '', teacher: null, examinable: true, mark_parts: [], periods_per_week: 0, sections: [], ...more })
  it('shows every class with a class column, and only the subjects that match', async () => {
    answers['/subjects'] = { data: [
      subject(1, 1, 'English', { teacher: { id: 5, name: 'Ayesha Siddiqui' } }),
      subject(2, 2, 'Science', { sections: [{ section: { id: 7, name: 'A' }, teacher: { id: 5, name: 'Ayesha Siddiqui' }, periods: 3 }] }),
      subject(3, 2, 'Art', { examinable: false }),
    ] }
    const { wrapper, router, lastFilter } = await open(SubjectsPage, 'class=all&teacher=5')
    const names = () => wrapper.findAll('tbody tr').map((row) => row.findAll('td').slice(1, 3).map((cell) => cell.find('p').exists() ? cell.find('p').text() : cell.text()).join(' '))
    // Subject teacher of one, on the timetable for the other.
    expect(names()).toEqual(['Class 1 English', 'Class 2 Science'])
    expect(JSON.stringify(lastFilter('/subjects') ?? {})).not.toContain('class_id":')

    await router.replace('/?class=all&teacher=missing&exams=0')
    await flushPromises()
    expect(names()).toEqual(['Class 2 Art'])
    expect(wrapper.find('header').text()).toContain('No teacher yet')

    await wrapper.findAll('button').find((button) => button.text() === 'Clear')!.trigger('click')
    await flushPromises()
    expect(names()).toHaveLength(3)
    expect(router.currentRoute.value.query).toEqual({ class: 'all' })
    wrapper.unmount()
  })
})

describe('allItems', () => {
  it('gets every page, not only the first hundred', async () => {
    const get = vi.spyOn(http, 'get').mockImplementation(async (_url, config) => {
      const page = Number((config as { params: { page: number } }).params.page)
      return { data: { data: [{ id: page }], meta: { ...meta, current_page: page, last_page: 3 }, categories: [], locations: [] } } as never
    })
    get.mockClear()
    expect((await allItems()).map((item) => item.id)).toEqual([1, 2, 3])
    expect(get).toHaveBeenCalledTimes(3)
  })
})
