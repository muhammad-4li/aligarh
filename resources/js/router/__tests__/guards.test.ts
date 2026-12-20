import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import type { RouteLocationNormalized } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import type { Me } from '@/types/api'
import { authGuard, safeRedirect } from '../guards'

function to(path: string, meta: RouteLocationNormalized['meta'] = {}, query: Record<string, string> = {}): RouteLocationNormalized {
  return { fullPath: path, path, meta, query, params: {}, hash: '', name: undefined, matched: [], redirectedFrom: undefined } as RouteLocationNormalized
}

const me: Me = {
  user: { id: 1, name: 'admin', email: 'a@b.c', type: 'employee', is_developer: false },
  school: { id: 'demo', name: 'Demo', title: null, logo_url: null },
  academic_session: null,
  academic_sessions: [],
  permissions: ['dashboard', 'students.index'],
}

describe('authGuard', () => {
  beforeEach(() => setActivePinia(createPinia()))

  function signedIn(): void {
    const auth = useAuthStore()
    auth.me = me
    auth.checked = true
  }

  function signedOut(): void {
    useAuthStore().clear()
  }

  it('sends guests to sign-in and remembers where they were going', async () => {
    signedOut()
    expect(await authGuard(to('/students?page=2'))).toEqual({ name: 'login', query: { redirect: '/students?page=2' } })
  })

  it('sends signed-in users away from the sign-in page', async () => {
    signedIn()
    expect(await authGuard(to('/login', { guest: true }, { redirect: '/account' }))).toBe('/account')
  })

  it('checks the page permission', async () => {
    signedIn()
    expect(await authGuard(to('/students', { permission: 'students.index' }))).toBe(true)
    expect(await authGuard(to('/users', { permission: 'users.index' }))).toEqual({ name: 'forbidden', query: { from: '/users' } })
  })

  it('never redirects to another site', () => {
    expect(safeRedirect('https://evil.example')).toEqual({ name: 'dashboard' })
    expect(safeRedirect('//evil.example')).toEqual({ name: 'dashboard' })
    expect(safeRedirect('/fees')).toBe('/fees')
  })
})
