import { createRouter, createWebHistory } from 'vue-router'
import { authGuard } from './guards'
import { routes } from './routes'

export const router = createRouter({
  history: createWebHistory('/app/'),
  routes,
  scrollBehavior(to, _from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash }
    return { top: 0 }
  },
})

router.beforeEach(authGuard)
