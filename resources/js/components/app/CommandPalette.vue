<script setup lang="ts">
import { CornerDownLeft, Search } from '@lucide/vue'
import { useMagicKeys, whenever } from '@vueuse/core'
import {
  DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, ListboxContent, ListboxFilter, ListboxItem,
  ListboxRoot, VisuallyHidden,
} from 'reka-ui'
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { visibleNavigation, type NavItem } from '@/router/nav'
import { useAuthStore } from '@/stores/auth'

/**
 * Ctrl + K (⌘ K on Mac): jump to any page by typing part of its name.
 * Students, guardians and staff are added to the results as their modules are rebuilt.
 */
const open = defineModel<boolean>('open', { default: false })
const auth = useAuthStore()
const router = useRouter()
const search = ref('')

const keys = useMagicKeys({
  passive: false,
  onEventFired(event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && event.type === 'keydown') {
      event.preventDefault()
    }
  },
})
whenever(() => Boolean(keys['Ctrl+K']?.value || keys['Meta+K']?.value), () => {
  open.value = true
})
watch(open, (isOpen) => {
  if (isOpen) search.value = ''
})

interface Entry {
  key: string
  label: string
  group: string
  item: NavItem
}

const entries = computed<Entry[]>(() =>
  visibleNavigation((rule) => auth.can(rule)).flatMap((group) =>
    group.items.map((item) => ({ key: `${group.label}/${item.label}`, label: item.label, group: group.label, item })),
  ),
)

const results = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
  if (words.length === 0) return entries.value
  return entries.value.filter((entry) => {
    const text = `${entry.label} ${entry.group}`.toLowerCase()
    return words.every((word) => text.includes(word))
  })
})

async function go(entry: Entry): Promise<void> {
  open.value = false
  if (entry.item.to) {
    await router.push(entry.item.to)
  } else if (entry.item.legacy) {
    window.location.assign(entry.item.legacy)
  }
}
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-50 bg-navy-950/50 backdrop-blur-[2px] data-[state=open]:animate-in data-[state=open]:fade-in-0" />
      <DialogContent class="fixed top-[12vh] left-1/2 z-50 w-[calc(100%-2rem)] max-w-xl -translate-x-1/2 overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-2xl data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95">
        <VisuallyHidden as-child><DialogTitle>Go to a page</DialogTitle></VisuallyHidden>
        <ListboxRoot highlight-on-hover @update:model-value="(value) => value && go(value as Entry)">
          <div class="flex items-center gap-3 border-b px-4">
            <Search class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            <ListboxFilter
              v-model="search"
              auto-focus
              placeholder="Type a page name, e.g. fees or attendance"
              class="h-12 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
              aria-label="Search pages"
            />
          </div>
          <ListboxContent class="max-h-[50vh] overflow-y-auto p-2">
            <p v-if="results.length === 0" class="px-3 py-8 text-center text-sm text-muted-foreground">
              No page matches “{{ search }}”.
            </p>
            <ListboxItem
              v-for="entry in results"
              :key="entry.key"
              :value="entry"
              class="flex cursor-default items-center gap-3 rounded-md px-3 py-2 text-sm outline-none data-[highlighted]:bg-muted"
            >
              <component :is="entry.item.icon" class="size-4 text-muted-foreground" aria-hidden="true" />
              <span class="flex-1">{{ entry.label }}</span>
              <span class="text-xs text-muted-foreground">{{ entry.group }}</span>
            </ListboxItem>
          </ListboxContent>
          <div class="flex items-center gap-4 border-t px-4 py-2 text-xs text-muted-foreground">
            <span class="flex items-center gap-1"><kbd class="rounded border px-1">↑</kbd><kbd class="rounded border px-1">↓</kbd> move</span>
            <span class="flex items-center gap-1"><kbd class="rounded border px-1"><CornerDownLeft class="size-3" /></kbd> open</span>
            <span class="flex items-center gap-1"><kbd class="rounded border px-1">Esc</kbd> close</span>
          </div>
        </ListboxRoot>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
