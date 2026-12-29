import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { toast } from 'vue-sonner'
import ContactActions from '../app/ContactActions.vue'
import ContactLink from '../app/ContactLink.vue'

const actions = (phone: string | null, email: string | null) => mount(ContactActions, { props: { name: 'Ali', phone, email } })

describe('ContactActions', () => {
  it('works when a mobile and an email are saved', () => {
    const wrapper = actions('03001234567', 'ali@example.com')
    expect(wrapper.findAll('a').map((link) => link.attributes('href'))).toEqual(['tel:03001234567', 'https://wa.me/923001234567', 'mailto:ali@example.com'])
    expect(wrapper.find('button[aria-label="Copy Ali\'s number"]').exists()).toBe(true)
    expect(wrapper.find('[role="img"]').exists()).toBe(false)
  })

  it('fades what is not saved and keeps all four in place', () => {
    const wrapper = actions(null, null)
    expect(wrapper.find('a, button').exists()).toBe(false)
    expect(wrapper.findAll('[role="img"]').map((icon) => icon.attributes('title'))).toEqual(['No phone number saved.', 'No phone number saved.', 'No email address saved.', 'No phone number to copy.'])
  })

  it('fades only WhatsApp for a landline', () => {
    const wrapper = actions('02134567890', 'ali@example.com')
    expect(wrapper.findAll('a')).toHaveLength(2)
    expect(wrapper.find('[role="img"]').attributes('aria-label')).toContain('WhatsApp Ali: 021-34567890 is not a mobile number')
  })

  it('turns yellow for a number or email that cannot be right, and says why when tapped', async () => {
    const warning = vi.spyOn(toast, 'warning').mockReturnValue(1)
    const wrapper = actions('0300123', 'ali@')
    expect(wrapper.find('a').exists()).toBe(false)
    const wrong = wrapper.findAll('button.text-warning')
    expect(wrong).toHaveLength(3)
    await wrong[0]!.trigger('click')
    expect(warning).toHaveBeenCalledWith(expect.stringContaining('11 digits'))
  })
})

describe('ContactLink', () => {
  const link = (value: string | null, empty?: string) => mount(ContactLink, { props: { kind: 'phone', value, empty } })

  it('links what works, warns about what does not and shows the empty text', () => {
    expect(link('03001234567').find('a').attributes('href')).toBe('tel:03001234567')
    expect(link('0300123').find('a').exists()).toBe(false)
    expect(link('0300123').find('.text-warning').text()).toContain('0300-123')
    expect(link(null, '–').text()).toBe('–')
    expect(link(null).text()).toBe('')
  })
})
