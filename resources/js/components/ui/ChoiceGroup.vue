<script setup lang="ts" generic="T extends string | number">
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import type { SelectOption } from './types'

/**
 * A short list (two to five choices) shown all at once as a row of buttons, so one click picks and
 * the choice is always in view: Boy or Girl, Cash or Bank, Teacher or Employee. Arrow keys move
 * between choices, as with radio buttons. For longer lists use Select or Combobox.
 */
const props = withDefaults(
  defineProps<{
    options: SelectOption<T>[]
    id?: string
    name?: string
    disabled?: boolean
    invalid?: boolean
    /** Fill the width of the form column (forms), or only as wide as the words (filter bars). */
    block?: boolean
    size?: 'sm' | 'md'
    class?: HTMLAttributes['class']
  }>(),
  { block: true, size: 'md' },
)
const model = defineModel<T | undefined>()
</script>

<template>
  <RadioGroupRoot
    :id="id"
    v-model="model"
    :name="name"
    :disabled="disabled"
    orientation="horizontal"
    :aria-invalid="invalid || undefined"
    :class="cn(
      'inline-flex max-w-full gap-0.5 overflow-x-auto rounded-md border border-input bg-muted/60 p-0.5 aria-[invalid]:border-danger',
      block && 'flex w-full',
      props.class,
    )"
  >
    <RadioGroupItem
      v-for="option in options"
      :key="String(option.value)"
      :value="option.value"
      :disabled="option.disabled"
      :class="cn(
        'inline-flex flex-1 items-center justify-center rounded-[5px] px-3 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors select-none',
        'hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50',
        'data-[state=checked]:bg-card data-[state=checked]:text-foreground data-[state=checked]:shadow-xs data-[state=checked]:ring-1 data-[state=checked]:ring-border',
        size === 'sm' ? 'h-7' : 'h-[2.125rem]',
      )"
    >
      {{ option.label }}
    </RadioGroupItem>
  </RadioGroupRoot>
</template>
