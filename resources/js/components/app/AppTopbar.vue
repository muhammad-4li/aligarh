<script setup lang="ts">
import { Menu, PanelLeft, Search } from '@lucide/vue'
import { Button, Tooltip } from '@/components/ui'
import { useUiStore } from '@/stores/ui'
import SessionSwitcher from './SessionSwitcher.vue'
import UserMenu from './UserMenu.vue'

defineEmits<{ search: [] }>()
const ui = useUiStore()
const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform)
</script>

<template>
  <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b bg-card/90 px-4 backdrop-blur supports-[backdrop-filter]:bg-card/75 lg:px-6">
    <Tooltip :text="ui.isDesktop ? (ui.sidebarCollapsed ? 'Show menu labels' : 'Hide menu labels') : 'Open menu'">
      <Button variant="ghost" size="icon-sm" :aria-label="ui.isDesktop ? 'Toggle menu labels' : 'Open menu'" @click="ui.toggleSidebar()">
        <PanelLeft v-if="ui.isDesktop" aria-hidden="true" />
        <Menu v-else aria-hidden="true" />
      </Button>
    </Tooltip>

    <SessionSwitcher class="hidden sm:flex" />

    <button
      type="button"
      class="ml-auto flex h-9 w-full max-w-72 items-center gap-2 rounded-md border bg-background px-3 text-sm text-muted-foreground shadow-xs hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring sm:w-72"
      @click="$emit('search')"
    >
      <Search class="size-4" aria-hidden="true" />
      <span class="flex-1 text-left">Go to…</span>
      <kbd class="hidden rounded border bg-card px-1.5 text-[11px] font-medium sm:inline">{{ isMac ? '⌘' : 'Ctrl' }} K</kbd>
    </button>

    <UserMenu />
  </header>
</template>
