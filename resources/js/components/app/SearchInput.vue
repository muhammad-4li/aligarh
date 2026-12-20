<script setup lang="ts">
import { Search, X } from '@lucide/vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

withDefaults(defineProps<{ placeholder?: string; label?: string }>(), { placeholder: 'Search…', label: 'Search' })
const model = defineModel<string>({ default: '' })
</script>

<template>
  <div class="relative w-full sm:max-w-xs">
    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
    <input
      v-model="model"
      type="search"
      :placeholder="placeholder"
      :aria-label="label"
      :class="cn(fieldClass, 'pr-9 pl-9 [&::-webkit-search-cancel-button]:hidden')"
    />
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
