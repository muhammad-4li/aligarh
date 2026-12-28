<script setup lang="ts" generic="T extends string | number">
import { Check, ChevronsUpDown } from '@lucide/vue'
import {
  ComboboxAnchor, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxItemIndicator, ComboboxPortal,
  ComboboxRoot, ComboboxTrigger, ComboboxViewport,
} from 'reka-ui'
import { computed, ref, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import type { SelectOption } from './types'
import { fieldClass } from './variants'

/** A select you can type in to filter: for classes, subjects, vendors and other long lists. */
const props = defineProps<{
  options: SelectOption<T>[]
  placeholder?: string
  id?: string
  disabled?: boolean
  invalid?: boolean
  emptyText?: string
  /** Most options drawn at once; long lists (hundreds of guardians) stay quick. Typing narrows the rest. */
  limit?: number
  name?: string
  class?: HTMLAttributes['class']
}>()
defineOptions({ inheritAttrs: false })
const model = defineModel<T | undefined>()
const search = ref('')

const filtered = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
  return words.length === 0 ? props.options : props.options.filter((option) => words.every((word) => option.label.toLowerCase().includes(word)))
})
const shown = computed(() => {
  const limit = props.limit ?? 100
  const first = filtered.value.slice(0, limit)
  // Keep the chosen option in the list so it stays highlighted.
  const chosen = filtered.value.find((option) => option.value === model.value)
  return chosen && !first.includes(chosen) ? [chosen, ...first] : first
})
const hidden = computed(() => filtered.value.length - shown.value.length)
const labelOf = (value: unknown) => props.options.find((option) => option.value === value)?.label ?? ''
</script>

<template>
  <ComboboxRoot v-model="model" :name="name" :disabled="disabled" ignore-filter open-on-click @update:open="(open) => !open && (search = '')">
    <ComboboxAnchor :class="cn(fieldClass, 'items-center gap-2 p-0 pr-2', props.class)" :aria-invalid="invalid || undefined">
      <ComboboxInput
        :id="id"
        v-bind="$attrs"
        v-model="search"
        :display-value="labelOf"
        :placeholder="placeholder ?? 'Type to search…'"
        class="h-full min-w-0 flex-1 bg-transparent px-3 text-sm outline-none placeholder:text-muted-foreground"
        @focus="($event.target as HTMLInputElement).select()"
      />
      <ComboboxTrigger aria-label="Show options"><ChevronsUpDown class="size-4 opacity-60" aria-hidden="true" /></ComboboxTrigger>
    </ComboboxAnchor>
    <ComboboxPortal>
      <ComboboxContent
        position="popper"
        :side-offset="4"
        class="z-50 max-h-72 w-(--reka-combobox-trigger-width) overflow-hidden rounded-lg border bg-popover text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0"
      >
        <ComboboxViewport class="p-1">
          <ComboboxEmpty class="px-2 py-6 text-center text-sm text-muted-foreground">{{ emptyText ?? 'No match.' }}</ComboboxEmpty>
          <ComboboxItem
            v-for="option in shown"
            :key="String(option.value)"
            :value="option.value"
            :disabled="option.disabled"
            class="relative flex cursor-default items-center rounded-md py-1.5 pr-8 pl-2 text-sm outline-none select-none data-[disabled]:opacity-50 data-[highlighted]:bg-muted"
          >
            {{ option.label }}
            <ComboboxItemIndicator class="absolute right-2 inline-flex"><Check class="size-4 text-primary" aria-hidden="true" /></ComboboxItemIndicator>
          </ComboboxItem>
          <p v-if="hidden > 0" class="px-2 py-1.5 text-xs text-muted-foreground">{{ hidden.toLocaleString() }} more. Keep typing to narrow the list.</p>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>
