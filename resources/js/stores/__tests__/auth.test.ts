import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { http } from '@/lib/http'
import type { Me } from '@/types/api'
import { useAuthStore } from '../auth'

const me: Me = {
  user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
  school: { id: 'demo', name: 'Demo School', title: null, logo_url: null },
  academic_session: { id: 1, title: '2025-2026', start: '2025-04-01', end: '2026-03-31' },
  academic_sessions: [],
  permissions: ['students.index'],
}

describe('auth store', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('signs in and knows the permissions', async () => {
    const post = vi.spyOn(http, 'post').mockResolvedValue({ data: { data: me } })
    const auth = useAuthStore()

    await auth.login({ login: 'admin', password: 'secret', remember: true })

    expect(post).toHaveBeenCalledWith('/auth/login', { login: 'admin', password: 'secret', remember: true })
    expect(auth.isSignedIn).toBe(true)
    expect(auth.can('students.index')).toBe(true)
    expect(auth.can('users.index')).toBe(false)
  })

  it('asks the server only once whether someone is signed in', async () => {
    const get = vi.spyOn(http, 'get').mockRejectedValue(new Error('401'))
    const auth = useAuthStore()

    await auth.ensureLoaded()
    await auth.ensureLoaded()

    expect(get).toHaveBeenCalledTimes(1)
    expect(auth.isSignedIn).toBe(false)
  })

  it('forgets the user even when sign-out fails on the server', async () => {
    vi.spyOn(http, 'post').mockRejectedValue(new Error('offline'))
    const auth = useAuthStore()
    auth.me = me

    await expect(auth.logout()).rejects.toThrow()
    expect(auth.isSignedIn).toBe(false)
  })
})
