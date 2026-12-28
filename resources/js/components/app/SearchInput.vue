<script setup lang="ts">
import { Search, X } from '@lucide/vue'
import { useEventListener } from '@vueuse/core'
import { ref } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

withDefaults(defineProps<{ placeholder?: string; label?: string }>(), { placeholder: 'Search…', label: 'Search' })
const model = defineModel<string>({ default: '' })
const input = ref<HTMLInputElement | null>(null)

// "/" jumps to the list's search from anywhere on the page, as in most web apps; Esc clears it.
useEventListener(document, 'keydown', (event: KeyboardEvent) => {
  if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return
  const target = event.target as HTMLElement | null
  if (target?.closest('input, textarea, select, [contenteditable="true"], [role="dialog"]')) return
  if (!input.value || input.value.offsetParent === null) return
  event.preventDefault()
  input.value.focus()
  input.value.select()
})
</script>

<template>
  <div class="relative w-full sm:max-w-xs">
    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
    <input
      ref="input"
      v-model="model"
      type="search"
      aria-keyshortcuts="/"
      @keydown.esc="model = ''"
      :placeholder="placeholder"
      :aria-label="label"
      :class="cn(fieldClass, 'peer pr-9 pl-9 [&::-webkit-search-cancel-button]:hidden')"
    />
    <kbd v-if="!model" class="pointer-events-none absolute top-1/2 right-2.5 hidden -translate-y-1/2 rounded border bg-muted px-1.5 font-sans text-[11px] text-muted-foreground peer-focus:hidden sm:block" aria-hidden="true">/</kbd>
    <button
      v-if="model"
      type="button"
      class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
      aria-label="Clear search"
      @click="model = ''"
    >
      <X class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
