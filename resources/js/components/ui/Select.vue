<script setup lang="ts" generic="T extends string | number">
import { Check, ChevronDown } from '@lucide/vue'
import {
  SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger,
  SelectValue, SelectViewport,
} from 'reka-ui'
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import Combobox from './Combobox.vue'
import type { SelectOption } from './types'
import { fieldClass } from './variants'

/**
 * A single select. A list longer than {@link SEARCH_FROM} choices (classes, vendors, exams…) gets a
 * search: you can type to narrow it. For two to five fixed choices in a form, ChoiceGroup is quicker.
 */
const props = withDefaults(defineProps<{
  options: SelectOption<T>[]
  placeholder?: string
  id?: string
  name?: string
  disabled?: boolean
  invalid?: boolean
  /** Force the search on or off; by default it comes on for long lists. */
  searchable?: boolean
  class?: HTMLAttributes['class']
}>(), { searchable: undefined })
defineOptions({ inheritAttrs: false })
const model = defineModel<T | undefined>()
const SEARCH_FROM = 9
const withSearch = computed(() => props.searchable ?? props.options.length >= SEARCH_FROM)
</script>

<template>
  <Combobox
    v-if="withSearch"
    v-bind="$attrs"
    :id="id"
    v-model="model"
    :name="name"
    :options="options"
    :placeholder="placeholder ?? 'Choose or type…'"
    :disabled="disabled"
    :invalid="invalid"
    :class="props.class"
  />
  <SelectRoot v-else v-model="model" :name="name" :disabled="disabled">
    <SelectTrigger
      v-bind="$attrs"
      :id="id"
      :aria-invalid="invalid || undefined"
      :class="cn(fieldClass, 'items-center justify-between gap-2 text-left data-[placeholder]:text-muted-foreground', props.class)"
    >
      <SelectValue :placeholder="placeholder ?? 'Choose…'" class="truncate" />
      <ChevronDown class="size-4 shrink-0 opacity-60" aria-hidden="true" />
    </SelectTrigger>
    <SelectPortal>
      <SelectContent
        position="popper"
        :side-offset="4"
        class="z-50 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-hidden rounded-lg border bg-popover text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=open]:fade-in-0"
      >
        <SelectViewport class="p-1">
          <SelectItem
            v-for="option in options"
            :key="String(option.value)"
            :value="option.value"
            :disabled="option.disabled"
            class="relative flex cursor-default items-center rounded-md py-1.5 pr-8 pl-2 text-sm outline-none select-none data-[disabled]:opacity-50 data-[highlighted]:bg-muted"
          >
            <SelectItemText>{{ option.label }}</SelectItemText>
            <SelectItemIndicator class="absolute right-2 inline-flex">
              <Check class="size-4 text-primary" aria-hidden="true" />
            </SelectItemIndicator>
          </SelectItem>
        </SelectViewport>
      </SelectContent>
    </SelectPortal>
  </SelectRoot>
</template>
