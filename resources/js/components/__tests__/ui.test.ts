import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import Button from '@/components/ui/Button.vue'
import Input from '@/components/ui/Input.vue'

describe('Button', () => {
  it('blocks clicks and shows a spinner while loading', async () => {
    const wrapper = mount(Button, { props: { loading: true }, slots: { default: 'Save' } })
    const button = wrapper.get('button')
    expect(button.attributes('disabled')).toBeDefined()
    expect(button.attributes('aria-busy')).toBe('true')
    expect(button.attributes('type')).toBe('button')
    expect(wrapper.find('svg.animate-spin').exists()).toBe(true)
  })

  it('applies variants and lets extra classes win', () => {
    const wrapper = mount(Button, { props: { variant: 'danger', class: 'px-8' }, slots: { default: 'Delete' } })
    expect(wrapper.classes()).toContain('bg-danger')
    expect(wrapper.classes()).toContain('px-8')
    expect(wrapper.classes()).not.toContain('px-4')
  })
})

describe('FormField', () => {
  it('links the label, the control and the error for screen readers', () => {
    const wrapper = mount(FormField, {
      props: { label: 'Name', error: 'Enter a name.', required: true },
      slots: { default: (field: Record<string, unknown>) => h(Input, field) },
    })
    const input = wrapper.get('input')
    const id = input.attributes('id')!
    expect(wrapper.get('label').attributes('for')).toBe(id)
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(input.attributes('aria-describedby')).toBe(`${id}-error`)
    expect(wrapper.get(`#${id}-error`).text()).toBe('Enter a name.')
  })
})

describe('MoneyInput', () => {
  it('accepts digits only and keeps the value as a string', async () => {
    const value = ref<string | null>(null)
    const Host = defineComponent({ setup: () => () => h(MoneyInput, { modelValue: value.value, 'onUpdate:modelValue': (v: string | null | undefined) => (value.value = v ?? null) }) })
    const input = mount(Host).get('input')

    await input.setValue('1,500')
    expect(value.value).toBe('1500')

    await input.setValue('15a')
    expect(value.value).toBe('1500')
    expect((input.element as HTMLInputElement).value).toBe('1500')

    await input.setValue('')
    expect(value.value).toBeNull()
  })
})
