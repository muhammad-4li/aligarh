import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import DateInput from '../app/DateInput.vue'
import DateRangeInput from '../app/DateRangeInput.vue'
import MonthInput from '../app/MonthInput.vue'
import { setDisplayFormats } from '@/lib/dates'

const day = (date: string) => document.querySelector<HTMLElement>(`[data-reka-calendar-cell-trigger][data-value="${date}"]:not([data-outside-view])`)
/** The last day counts once it is pointed at or focused, as it always is with a mouse, finger or keyboard. */
async function choose(date: string): Promise<void> {
  day(date)?.focus()
  await flushPromises()
  day(date)?.click()
  await flushPromises()
}
const button = (text: string) => [...document.querySelectorAll('button')].find((item) => item.textContent?.trim() === text)

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(new Date(2025, 9, 22, 12))
})
afterEach(() => vi.useRealTimers())

describe('DateInput', () => {
  it('takes a typed date and gives null when emptied', async () => {
    const wrapper = mount(DateInput, { props: { modelValue: null }, attrs: { id: 'born' } })
    const input = wrapper.get('input#born')
    await input.setValue('2015-03-09')
    await input.setValue('')
    expect(wrapper.emitted('update:modelValue')).toEqual([['2015-03-09'], [null]])
  })

  it('shows the date in the school\'s format and takes it typed in figures', async () => {
    setDisplayFormats('D MMM YYYY', null)
    const wrapper = mount(DateInput, { props: { modelValue: '2025-10-20', max: '2025-10-22' } })
    const input = wrapper.get('input')
    expect((input.element as HTMLInputElement).value).toBe('20 Oct 2025')
    expect(input.attributes('placeholder')).toBe('DD/MM/YYYY')
    await input.trigger('focus')
    expect((input.element as HTMLInputElement).value).toBe('20/10/2025')
    await input.setValue('5/10/2025')
    await input.trigger('blur')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['2025-10-05'])
    expect((input.element as HTMLInputElement).value).toBe('5 Oct 2025')
    await input.setValue('35/10/2025')
    await input.trigger('blur')
    expect(wrapper.text()).toContain('Type the date as DD/MM/YYYY')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual([null])
    await input.setValue('25/10/2025')
    await input.trigger('blur')
    expect(wrapper.text()).toContain('Choose 22 Oct 2025 or earlier.')
  })

  it('picks a day from the calendar and closes it', async () => {
    const wrapper = mount(DateInput, { props: { modelValue: '2025-10-20', max: '2025-10-22' }, attachTo: document.body })
    await wrapper.get('[aria-label="Open calendar"]').trigger('click')
    await flushPromises()
    expect(day('2025-10-23')?.hasAttribute('data-disabled')).toBe(true)
    day('2025-10-15')?.click()
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')).toEqual([['2025-10-15']])
    expect(wrapper.get('[aria-label="Open calendar"]').attributes('aria-expanded')).toBe('false')
    wrapper.unmount()
  })
})

describe('MonthInput', () => {
  it('picks a month of the year shown and keeps months outside the limits off', async () => {
    const wrapper = mount(MonthInput, { props: { modelValue: '2025-06', min: '2025-04' }, attachTo: document.body })
    expect(wrapper.get('button').text()).toBe('June 2025')
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(document.querySelector('[aria-label="March 2025"]')?.hasAttribute('disabled')).toBe(true)
    expect(document.querySelector('[aria-label="Previous year"]')?.hasAttribute('disabled')).toBe(true)
    document.querySelector<HTMLButtonElement>('[aria-label="August 2025"]')!.click()
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')).toEqual([['2025-08']])
    wrapper.unmount()
  })
})

describe('DateRangeInput', () => {
  it('names a common period, and shows the days of any other', () => {
    const text = (modelValue: object) => mount(DateRangeInput, { props: { label: 'Dates', modelValue } }).get('button').text()
    expect(text({ from: '2025-10-01', to: '2025-10-22' })).toBe('This month')
    expect(text({ from: '2025-10-02', to: '2025-10-05' })).toBe('2 Oct 2025 – 5 Oct 2025')
    expect(text({ from: '2025-10-02' })).toBe('From 2 Oct 2025')
    expect(text({})).toBe('All dates')
    expect(text({ from: 'not-a-date', to: null })).not.toBe('All dates')
  })

  it('sends a range only once both days are chosen', async () => {
    const wrapper = mount(DateRangeInput, { props: { label: 'Dates', modelValue: {} }, attachTo: document.body })
    await wrapper.get('button').trigger('click')
    await flushPromises()
    await choose('2025-10-06')
    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    await choose('2025-10-10')
    expect(wrapper.emitted('update:modelValue')).toEqual([[{ from: '2025-10-06', to: '2025-10-10' }]])
    wrapper.unmount()
  })

  it('applies a preset, and offers "All dates" only when it may be empty', async () => {
    const wrapper = mount(DateRangeInput, { props: { label: 'Period', clearable: false, modelValue: { from: '2025-10-22', to: '2025-10-22' } }, attachTo: document.body })
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(button('All dates')).toBeUndefined()
    button('Last month')?.click()
    await flushPromises()
    expect(wrapper.emitted('update:modelValue')).toEqual([[{ from: '2025-09-01', to: '2025-09-30' }]])
    wrapper.unmount()
  })
})
