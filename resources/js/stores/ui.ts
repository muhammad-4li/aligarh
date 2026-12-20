import { useColorMode, useLocalStorage, useMediaQuery } from '@vueuse/core'
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export type ThemeChoice = 'light' | 'dark' | 'auto'

/** Layout and theme preferences, kept in the browser. */
export const useUiStore = defineStore('ui', () => {
  const theme = useColorMode({
    selector: 'html',
    attribute: 'class',
    storageKey: 'aligarh-theme',
    initialValue: 'auto',
  })

  /** Desktop: sidebar shows labels or only icons. */
  const sidebarCollapsed = useLocalStorage('aligarh-sidebar-collapsed', false)
  /** Phone and tablet: sidebar is a drawer. */
  const mobileNavOpen = ref(false)
  const isDesktop = useMediaQuery('(min-width: 1024px)')

  const themeChoice = computed<ThemeChoice>({
    get: () => theme.store.value as ThemeChoice,
    set: (value) => {
      theme.store.value = value
    },
  })

  function toggleSidebar(): void {
    if (isDesktop.value) {
      sidebarCollapsed.value = !sidebarCollapsed.value
    } else {
      mobileNavOpen.value = !mobileNavOpen.value
    }
  }

  return { themeChoice, sidebarCollapsed, mobileNavOpen, isDesktop, toggleSidebar }
})
