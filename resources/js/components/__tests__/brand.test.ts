import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AppLogo from '@/components/app/AppLogo.vue'
import BrandLogo from '@/components/app/BrandLogo.vue'
import BrandMark from '@/components/app/BrandMark.vue'
import PoweredBy from '@/components/app/PoweredBy.vue'

describe('Brand', () => {
  it('draws the mark hidden from screen readers unless it has a title', () => {
    expect(mount(BrandMark).get('svg').attributes('aria-hidden')).toBe('true')
    const titled = mount(BrandMark, { props: { title: 'Aligarh' } }).get('svg')
    expect(titled.attributes('role')).toBe('img')
    expect(titled.attributes('aria-label')).toBe('Aligarh')
  })

  it('leaves out the spark when asked, for small sizes', () => {
    expect(mount(BrandMark).findAll('path')).toHaveLength(6)
    expect(mount(BrandMark, { props: { spark: false } }).findAll('path')).toHaveLength(5)
  })

  it('names the logo once for screen readers', () => {
    const logo = mount(BrandLogo)
    expect(logo.attributes('aria-label')).toBe('Aligarh')
    expect(logo.text()).toContain('garh')
  })

  it('links the sign-off to HashManagement', () => {
    const link = mount(PoweredBy).get('a')
    expect(link.text()).toBe('HashManagement')
    expect(link.attributes('href')).toBe('https://hashmanagement.com')
    expect(link.attributes('rel')).toContain('noopener')
  })

  it('falls back to the Aligarh mark when the school has no logo', () => {
    const logo = mount(AppLogo, { props: { name: 'Aligarh School' } })
    expect(logo.find('[data-testid="aligarh-mark"]').exists()).toBe(true)
    expect(logo.find('img').exists()).toBe(false)
  })
})
