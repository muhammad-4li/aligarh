import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import { setDisplayFormats } from '@/lib/dates'
import { http } from '@/lib/http'
import { allows, type PermissionRule, DEVELOPER } from '@/lib/permissions'
import type { ApiResource, Me, Message } from '@/types/api'

export interface Credentials {
  login: string
  password: string
  remember: boolean
}

/** The signed-in user, the school and what they may do. Loaded once, refreshed after changes. */
export const useAuthStore = defineStore('auth', () => {
  const me = ref<Me | null>(null)
  /** True once we have asked the server who is signed in (so guards don't ask twice). */
  const checked = ref(false)

  const user = computed(() => me.value?.user ?? null)
  const school = computed(() => me.value?.school ?? null)
  const academicSession = computed(() => me.value?.academic_session ?? null)
  const academicSessions = computed(() => me.value?.academic_sessions ?? [])
  const isSignedIn = computed(() => me.value !== null)
  // Every date on screen follows the school's chosen format.
  watch(() => [school.value?.date_format, school.value?.time_format], ([date, time]) => setDisplayFormats(date, time), { immediate: true })
  const permissionSet = computed(() => {
    const names = new Set(me.value?.permissions ?? [])
    if (me.value?.user.is_developer) names.add(DEVELOPER)
    return names
  })

  function can(rule: PermissionRule): boolean {
    return allows(permissionSet.value, rule)
  }

  /** Ask the server once whether a session exists. A 401 just means "not signed in". */
  async function ensureLoaded(): Promise<void> {
    if (checked.value) return
    try {
      await refresh()
    } catch {
      me.value = null
    } finally {
      checked.value = true
    }
  }

  async function refresh(): Promise<void> {
    const { data } = await http.get<ApiResource<Me>>('/me')
    me.value = data.data
  }

  async function login(credentials: Credentials): Promise<void> {
    const { data } = await http.post<ApiResource<Me>>('/auth/login', credentials)
    me.value = data.data
    checked.value = true
  }

  async function logout(): Promise<void> {
    try {
      await http.post('/auth/logout')
    } finally {
      clear()
    }
  }

  function clear(): void {
    me.value = null
    checked.value = true
  }

  async function switchAcademicSession(id: number): Promise<void> {
    const { data } = await http.put<ApiResource<Me>>('/me/academic-session', { academic_session_id: id })
    me.value = data.data
  }

  async function changePassword(payload: {
    current_password: string
    password: string
    password_confirmation: string
  }): Promise<string> {
    const { data } = await http.put<Message>('/me/password', payload)
    return data.message
  }

  return {
    me,
    checked,
    user,
    school,
    academicSession,
    academicSessions,
    isSignedIn,
    can,
    ensureLoaded,
    refresh,
    login,
    logout,
    clear,
    switchAcademicSession,
    changePassword,
  }
})
