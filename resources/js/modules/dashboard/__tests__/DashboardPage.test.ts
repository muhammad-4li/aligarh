import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import * as api from '../api'
import DashboardPage from '../pages/DashboardPage.vue'
import type { DashboardData } from '../types'

const months = ['2025-04', '2025-05']
const full: DashboardData = {
  date: '2025-10-20',
  months,
  counts: { students: 4, student_capacity: 100, teachers: 1, employees: 1, guardians: 2, classes: 2, users: 2, books: 0, items: 0, vendors: 0, vouchers: 0 },
  attendance_today: {
    students: { total: 4, marked: 4, present: 3, absent: 1 },
    teachers: { total: 1, marked: 0, present: 0, absent: 0 },
    employees: { total: 1, marked: 0, present: 0, absent: 0 },
  },
  attendance_trend: { students: [null, 75], teachers: [null, null], employees: [null, null] },
  fees: { collected: ['3000.00', '0.00'], billed: ['3000.00', '3000.00'], collected_today: '1500.00', collected_in_session: '3000.00', outstanding: '3000.00' },
  expenses: { by_type: [{ type: 'Bills', amounts: ['0.00', '12000.00'], total: '12000.00' }], total: '12000.00' },
  notices: [{ id: 1, title: 'Parent-teacher meeting', notice: 'Saturday', till_date: '2025-10-27' }],
}

// Charts need a real canvas; the cards around them are what is tested here.
const stubs = { FeeChart: { template: '<div data-chart="fees" />' }, AttendanceChart: { template: '<div data-chart="attendance" />' }, ExpensesCard: { template: '<div data-chart="expenses" />' } }

function mountPage() {
  return mount(DashboardPage, { global: { stubs } })
}

describe('DashboardPage', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    const auth = useAuthStore()
    auth.me = {
      user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
      school: { id: 'demo', name: 'Demo', title: null, logo_url: null },
      academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' },
      academic_sessions: [],
      permissions: ['dashboard', 'fee.index'],
    }
  })

  it('shows the headline numbers, attendance today and notices', async () => {
    vi.spyOn(api, 'fetchDashboard').mockResolvedValue(full)
    const wrapper = mountPage()
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('Fees collected today')
    expect(text).toContain('Rs 1,500')
    expect(text).toContain('3 present · 1 absent')
    expect(text).toContain('Not taken yet')
    expect(text).toContain('Parent-teacher meeting')
    expect(wrapper.find('[data-chart="fees"]').exists()).toBe(true)
    // Quick actions follow permissions.
    expect(text).toContain('Collect a fee')
    expect(text).not.toContain('Mark attendance')
  })

  it('leaves out the parts the role does not include', async () => {
    vi.spyOn(api, 'fetchDashboard').mockResolvedValue({ ...full, fees: null, expenses: null })
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).not.toContain('Fees collected today')
    expect(wrapper.find('[data-chart="fees"]').exists()).toBe(false)
    expect(wrapper.find('[data-chart="expenses"]').exists()).toBe(false)
  })

  it('says so when the role has no dashboard figures', async () => {
    vi.spyOn(api, 'fetchDashboard').mockResolvedValue({ ...full, counts: null, attendance_today: null, attendance_trend: null, fees: null, expenses: null, notices: null })
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('Your role does not include any dashboard figures')
  })

  it('offers to try again when loading fails', async () => {
    const fetch = vi.spyOn(api, 'fetchDashboard').mockRejectedValueOnce(new ApiError('Could not reach the server.', 0)).mockResolvedValue(full)
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('Could not reach the server.')
    await wrapper.findAll('button').find((button) => button.text().includes('Try again'))!.trigger('click')
    await flushPromises()

    expect(fetch).toHaveBeenCalledTimes(2)
    expect(wrapper.text()).toContain('Fees collected today')
  })
})
