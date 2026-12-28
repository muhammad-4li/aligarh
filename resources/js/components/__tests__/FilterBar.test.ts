import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import FilterBar from '@/components/app/FilterBar.vue'
import NumberRangeInput from '@/components/app/NumberRangeInput.vue'
import { choiceTag, dateTag, numberTag, tagList } from '@/lib/filters'

describe('FilterBar', () => {
  it('has no "More filters" button when a list has no more filters', () => {
    expect(mount(FilterBar).text()).not.toContain('More filters')
  })

  it('shows the other filters in the same form, and their tags only while they are hidden', async () => {
    const tags = [{ keys: ['gender'], label: 'Girls' }, { keys: ['age_from', 'age_to'], label: 'Age: 5 to 8' }]
    const wrapper = mount(FilterBar, { props: { tags }, slots: { more: '<p>Extra field</p>' }, attachTo: document.body })
    const button = wrapper.findAll('button').find((item) => item.text().includes('More filters'))!
    expect(button.text()).toContain('2')
    expect(wrapper.text()).not.toContain('Extra field')

    await wrapper.get('button[aria-label="Remove filter Age: 5 to 8"]').trigger('click')
    expect(wrapper.emitted('remove')).toEqual([[['age_from', 'age_to']]])

    await button.trigger('click')
    expect(document.querySelector('[role="dialog"]')).toBeNull()
    expect(wrapper.get('[role="group"][aria-label="More filters"]').text()).toBe('Extra field')
    expect(button.text()).toContain('Fewer filters')
    expect(wrapper.text()).not.toContain('Girls')

    await button.trigger('click')
    expect(wrapper.text()).not.toContain('Extra field')
    expect(wrapper.text()).toContain('Girls')
    wrapper.unmount()
  })
})

describe('NumberRangeInput', () => {
  afterEach(() => vi.useRealTimers())

  it('sends the range once typing stops, digits only', async () => {
    vi.useFakeTimers()
    const wrapper = mount(NumberRangeInput, { props: { label: 'Amount' } })
    const [from, to] = wrapper.findAll('input')
    // setValue() would also send "change", as if the box had been left.
    const type = async (box: typeof from, text: string) => {
      ;(box!.element as HTMLInputElement).value = text
      await box!.trigger('input')
    }
    await type(from, '1')
    await type(from, '1,500')
    expect((from!.element as HTMLInputElement).value).toBe('1500')
    await type(to, '2')
    await vi.advanceTimersByTimeAsync(600)
    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    expect(wrapper.text()).toContain('smaller than the first')
    await type(to, '2000')
    await vi.advanceTimersByTimeAsync(600)
    expect(wrapper.emitted('update:modelValue')).toEqual([[{ from: '1500', to: '2000' }]])
  })

  it('keeps a number typed just before the panel closes', async () => {
    const changed = vi.fn()
    const wrapper = mount(NumberRangeInput, { props: { label: 'Age', 'onUpdate:modelValue': changed } })
    await wrapper.get('input').setValue('6')
    wrapper.unmount()
    expect(changed).toHaveBeenCalledWith({ from: '6', to: undefined })
  })
})

describe('filter tags', () => {
  it('words ranges and leaves out what is off or unknown', () => {
    const options = [{ value: 'all', label: 'Any' }, { value: 'Cash', label: 'Cash' }]
    expect(tagList(
      choiceTag('method', 'Cash', options, 'Paid by'), choiceTag('method', undefined, options), choiceTag('method', 'Gold', options), false,
      dateTag('Due', ['due_from', 'due_to'], '2025-05-01', '2025-05-10'), dateTag('Due', ['due_from', 'due_to'], undefined, undefined),
      numberTag('Age', ['age_from', 'age_to'], '5', undefined), numberTag('Age', ['age_from', 'age_to'], undefined, '8'),
    ).map((tag) => tag.label)).toEqual(['Paid by: Cash', 'Due: 1 May 2025 to 10 May 2025', 'Age: from 5', 'Age: up to 8'])
  })
})
