import { createHead } from '@unhead/vue/client'
import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import { setUnauthenticatedHandler } from './lib/http'
import { router } from './router'
import { useAuthStore } from './stores/auth'
import './styles/app.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(createHead())
app.use(router)

// Session ended (signed out elsewhere, account switched off): go to sign-in and come back after.
setUnauthenticatedHandler(() => {
  useAuthStore(pinia).clear()
  const current = router.currentRoute.value
  if (!current.meta.guest) {
    void router.push({ name: 'login', query: { redirect: current.fullPath } })
  }
})

void router.isReady().then(() => app.mount('#app'))
