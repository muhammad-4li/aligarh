<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import AppSidebar from '@/components/app/AppSidebar.vue'
import ActingForBar from '@/components/app/ActingForBar.vue'
import AppTopbar from '@/components/app/AppTopbar.vue'
import CommandPalette from '@/components/app/CommandPalette.vue'
import Sheet from '@/components/ui/Sheet.vue'
import { cn } from '@/lib/cn'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const route = useRoute()
const searchOpen = ref(false)

// Close the phone menu after moving to another page.
watch(() => route.fullPath, () => (ui.mobileNavOpen = false))
</script>

<template>
  <div class="flex min-h-dvh">
    <a
      href="#main"
      class="sr-only z-50 rounded-md bg-primary px-4 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
    >Skip to content</a>

    <aside
      :class="cn('sticky top-0 hidden h-dvh shrink-0 transition-[width] duration-200 lg:block print:hidden', ui.sidebarCollapsed ? 'w-[4.25rem]' : 'w-64')"
    >
      <AppSidebar :collapsed="ui.sidebarCollapsed" />
    </aside>

    <Sheet v-model:open="ui.mobileNavOpen" title="Menu" side="left" hide-title class="w-72 border-none p-0 [&>button]:text-white">
      <AppSidebar @navigate="ui.mobileNavOpen = false" />
    </Sheet>

    <div class="flex min-w-0 flex-1 flex-col">
      <ActingForBar />
      <AppTopbar class="print:hidden" @search="searchOpen = true" />
      <main id="main" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 focus:outline-none lg:px-8 lg:py-8 print:max-w-none print:p-0">
        <RouterView v-slot="{ Component }">
          <Transition
            mode="out-in"
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-1 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
          >
            <component :is="Component" :key="route.path" />
          </Transition>
        </RouterView>
      </main>
    </div>

    <CommandPalette v-model:open="searchOpen" />
  </div>
</template>
