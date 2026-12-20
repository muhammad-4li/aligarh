import type { RouteLocationNormalized, RouteLocationRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

/**
 * Where a navigation should go: signed-out users to sign-in (keeping where they wanted to go),
 * signed-in users away from the sign-in pages, and users without the permission to "No access".
 */
export async function authGuard(to: RouteLocationNormalized): Promise<true | RouteLocationRaw> {
  if (to.meta.public) return true

  const auth = useAuthStore()
  await auth.ensureLoaded()

  if (to.meta.guest) {
    return auth.isSignedIn ? safeRedirect(to.query.redirect) : true
  }

  if (!auth.isSignedIn) {
    return { name: 'login', query: to.fullPath !== '/' ? { redirect: to.fullPath } : {} }
  }

  if (!auth.can(to.meta.permission)) {
    return { name: 'forbidden', query: { from: to.fullPath } }
  }

  return true
}

/** Only follow redirects inside the app (never to another site). */
export function safeRedirect(value: unknown): RouteLocationRaw {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') ? value : { name: 'dashboard' }
}
