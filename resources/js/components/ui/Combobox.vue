<script setup lang="ts" generic="T extends string | number">
import { Check, ChevronsUpDown, X } from '@lucide/vue'
import {
  ComboboxAnchor, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxItemIndicator, ComboboxPortal,
  ComboboxRoot, ComboboxTrigger, ComboboxViewport,
} from 'reka-ui'
import { computed, ref, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import { hasPhone } from '@/lib/contact'
import type { SelectOption } from './types'
import { fieldClass } from './variants'

/**
 * A select you can type in to filter: for classes, subjects, vendors and other long lists.
 * Opening it always shows the whole list, with the current choice ticked and in grey in the box; typing
 * narrows the list. The X takes the choice away, back to the list's "all" or "none" choice if it has one.
 */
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
const open = ref(false)
const root = ref<HTMLElement | null>(null)

const filtered = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
  return words.length === 0 ? props.options : props.options.filter((option) => words.every((word) => option.label.toLowerCase().includes(word) || hasPhone(option.label, word)))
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

/** The values this app gives to "All classes", "No teacher chosen" and the like. */
const EMPTY: Array<string | number> = ['all', 'none', '', 0]
const emptyOption = computed(() => props.options.find((option) => EMPTY.includes(option.value)))
const hasChoice = computed(() => model.value !== undefined && model.value !== null && model.value !== emptyOption.value?.value && labelOf(model.value) !== '')
const canClear = computed(() => !props.disabled && (open.value ? search.value !== '' : hasChoice.value))
const hint = computed(() => (open.value && labelOf(model.value)) || props.placeholder || 'Type to search…')

function onOpen(value: boolean): void {
  open.value = value
  // While closed the box holds the name of the choice. Left there, it would filter the list down to that
  // one option. Anything else in the box is what the user has just typed, so it stays.
  if (!value || search.value === labelOf(model.value)) search.value = ''
}
function clear(): void {
  if (open.value) search.value = ''
  else model.value = emptyOption.value?.value
  root.value?.querySelector('input')?.focus()
}
</script>

<template>
  <ComboboxRoot v-model="model" :name="name" :disabled="disabled" ignore-filter open-on-click @update:open="onOpen">
    <ComboboxAnchor :class="cn(fieldClass, 'items-center gap-2 p-0 pr-2', props.class)" :aria-invalid="invalid || undefined">
      <span ref="root" class="contents">
        <ComboboxInput
          :id="id"
          v-bind="$attrs"
          v-model="search"
          :display-value="labelOf"
          :placeholder="hint"
          class="h-full min-w-0 flex-1 bg-transparent px-3 text-sm outline-none placeholder:text-muted-foreground"
          @focus="($event.target as HTMLInputElement).select()"
        />
      </span>
      <button
        v-if="canClear"
        type="button"
        :aria-label="open ? 'Clear search' : 'Clear choice'"
        class="-mr-1 inline-flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
        @click.stop="clear"
      >
        <X class="size-3.5" aria-hidden="true" />
      </button>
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
