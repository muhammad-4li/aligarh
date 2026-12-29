import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import EmailInput from '@/components/app/EmailInput.vue'
import FormField from '@/components/app/FormField.vue'
import CnicInput from '@/components/app/CnicInput.vue'
import NumberInput from '@/components/app/NumberInput.vue'
import PhoneInput from '@/components/app/PhoneInput.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import Avatar from '@/components/ui/Avatar.vue'
import Button from '@/components/ui/Button.vue'
import ChoiceGroup from '@/components/ui/ChoiceGroup.vue'
import Combobox from '@/components/ui/Combobox.vue'
import Input from '@/components/ui/Input.vue'
import Select from '@/components/ui/Select.vue'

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

describe('Avatar', () => {
  it('shows the initials at once when there is no photo', () => {
    expect(mount(Avatar, { props: { name: 'Ali Tariq' } }).text()).toBe('AT')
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

describe('ChoiceGroup', () => {
  it('shows every choice and picks one with a click', async () => {
    const wrapper = mount(ChoiceGroup, { props: { modelValue: 'Cash', options: [{ value: 'Cash', label: 'Cash' }, { value: 'Chalan', label: 'Bank' }] } })
    const items = wrapper.findAll('[role="radio"]')
    expect(items.map((item) => item.text())).toEqual(['Cash', 'Bank'])
    expect(items[0]!.attributes('aria-checked')).toBe('true')
    await items[1]!.trigger('click')
    expect(wrapper.emitted('update:modelValue')).toEqual([['Chalan']])
  })
})

describe('Select', () => {
  it('lets a long list be searched by typing, and keeps short lists as a plain select', () => {
    const many = Array.from({ length: 12 }, (_, index) => ({ value: String(index), label: `Class ${index}` }))
    expect(mount(Select, { props: { options: many, modelValue: '3' } }).find('input[role="combobox"]').exists()).toBe(true)
    expect(mount(Select, { props: { options: many.slice(0, 3), modelValue: '1' } }).find('input').exists()).toBe(false)
    expect(mount(Select, { props: { options: many.slice(0, 3), searchable: true } }).find('input[role="combobox"]').exists()).toBe(true)
  })
})

describe('Combobox', () => {
  const classes = Array.from({ length: 12 }, (_, index) => ({ value: String(index + 1), label: `Class ${index + 1}` }))
  const settle = async () => {
    await flushPromises()
    await new Promise((resolve) => setTimeout(resolve, 20))
  }
  const listed = () => [...document.querySelectorAll('[role="option"]')].map((item) => item.textContent?.trim())
  function open(options: Array<{ value: string; label: string }>, start: string | undefined) {
    const value = ref<string | undefined>(start)
    const Host = defineComponent({ setup: () => () => h(Combobox<string>, { options, modelValue: value.value, 'onUpdate:modelValue': (v: string | undefined) => (value.value = v) }) })
    const wrapper = mount(Host, { attachTo: document.body })
    const input = wrapper.get('input')
    return { value, wrapper, input, element: input.element as HTMLInputElement }
  }

  it('shows the whole list when something is already chosen, and puts the name back when closed', async () => {
    const { wrapper, input, element } = open(classes, '3')
    await settle()
    expect(element.value).toBe('Class 3')

    await input.trigger('click')
    await settle()
    expect(listed()).toHaveLength(12)
    expect(element.value).toBe('')
    expect(element.placeholder).toBe('Class 3')

    await input.setValue('12')
    await settle()
    expect(listed()).toEqual(['Class 12'])

    await wrapper.get('button[aria-label="Clear search"]').trigger('click')
    await settle()
    expect(listed()).toHaveLength(12)

    await input.trigger('keydown', { key: 'Escape' })
    await settle()
    expect(listed()).toEqual([])
    expect(element.value).toBe('Class 3')
    wrapper.unmount()
  })

  it('keeps the first letter typed into a closed list', async () => {
    const { wrapper, input } = open(classes, '3')
    await settle()
    await input.setValue('11')
    await settle()
    expect(listed()).toEqual(['Class 11'])
    wrapper.unmount()
  })

  it('takes the choice away with the X, back to "all" when the list has it', async () => {
    const plain = open(classes, '3')
    await settle()
    await plain.wrapper.get('button[aria-label="Clear choice"]').trigger('click')
    await settle()
    expect(plain.value.value).toBeUndefined()
    expect(plain.element.value).toBe('')
    plain.wrapper.unmount()

    const filter = open([{ value: 'all', label: 'All classes' }, ...classes], '3')
    await settle()
    await filter.wrapper.get('button[aria-label="Clear choice"]').trigger('click')
    await settle()
    expect(filter.value.value).toBe('all')
    expect(filter.element.value).toBe('All classes')
    expect(filter.wrapper.find('button[aria-label="Clear choice"]').exists()).toBe(false)
    filter.wrapper.unmount()
  })
})

describe('PhoneInput', () => {
  it('groups the number as it is typed and gives digits only', async () => {
    const wrapper = mount(PhoneInput, { props: { modelValue: '03001234567' } })
    const input = wrapper.get('input')
    expect((input.element as HTMLInputElement).value).toBe('0300-1234567')
    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    await input.setValue('02134567890')
    expect((input.element as HTMLInputElement).value).toBe('021-34567890')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['02134567890'])
  })
})

describe('PhoneInput, number typed without its 0', () => {
  it('puts the 0 in, and leaves saved numbers alone', async () => {
    const wrapper = mount(PhoneInput, { props: { modelValue: '' } })
    const input = wrapper.get<HTMLInputElement>('input')
    await input.setValue('3')
    expect(input.element.value).toBe('03')
    await input.setValue('3453456345')
    expect(input.element.value).toBe('0345-3456345')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['03453456345'])

    for (const [saved, shown] of [['3001234567', '0300-1234567'], ['34534563456', '34534563456']] as const) {
      const old = mount(PhoneInput, { props: { modelValue: saved } })
      expect(old.get<HTMLInputElement>('input').element.value).toBe(shown)
      expect(old.emitted('update:modelValue')).toBeUndefined()
    }
  })
})

describe('CnicInput', () => {
  it('puts the dashes in, and takes a passport number', async () => {
    const wrapper = mount(CnicInput, { props: { modelValue: '', 'onUpdate:modelValue': (value: string | null | undefined) => wrapper.setProps({ modelValue: value }) } })
    const input = wrapper.get<HTMLInputElement>('input')
    await input.setValue('4210112345671')
    expect(input.element.value).toBe('42101-1234567-1')
    await input.setValue('AB1234567')
    expect(input.element.value).toBe('AB1234567')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['AB1234567'])
  })
})

describe('NumberInput', () => {
  it('takes only numbers', async () => {
    const wrapper = mount(NumberInput, { props: { modelValue: '30', 'onUpdate:modelValue': (value: string | number | null | undefined) => wrapper.setProps({ modelValue: value }) } })
    const input = wrapper.get<HTMLInputElement>('input')
    await input.setValue('30a')
    expect(input.element.value).toBe('30')
    await input.setValue('-3')
    expect(input.element.value).toBe('30')
    await input.setValue('1,250')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['1250'])
  })
})

describe('EmailInput', () => {
  it('offers to fix a slip in the domain', async () => {
    const wrapper = mount(EmailInput, { props: { modelValue: '', 'onUpdate:modelValue': (value: string | null | undefined) => wrapper.setProps({ modelValue: value }) } })
    await wrapper.get('input').setValue('Ali@Gmial.com')
    await wrapper.get('input').trigger('blur')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['ali@gmial.com'])
    expect(wrapper.text()).toContain('Did you mean ali@gmail.com?')
    await wrapper.get('button').trigger('click')
    expect(wrapper.emitted('update:modelValue')!.at(-1)).toEqual(['ali@gmail.com'])
  })
})
