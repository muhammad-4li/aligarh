import { createMemoryHistory, createRouter } from 'vue-router'
import { describe, expect, it } from 'vitest'
import { routes } from '../routes'

const router = createRouter({ history: createMemoryHistory('/app/'), routes })

describe('routes', () => {
  it('opens the dashboard on the home page, not the empty sign-in layout', () => {
    expect(router.resolve('/').name).toBe('dashboard')
    expect(router.resolve({ name: 'dashboard' }).path).toBe('/')
  })

  it('keeps the addresses of the sign-in pages', () => {
    expect(router.resolve('/login').name).toBe('login')
    expect(router.resolve('/forgot-password').name).toBe('forgot-password')
    expect(router.resolve('/reset-password/abc')).toMatchObject({ name: 'reset-password', params: { token: 'abc' } })
  })
})
