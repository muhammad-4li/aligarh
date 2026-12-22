<script setup lang="ts">
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

/** A panel that opens from the #trigger slot (rendered as-child), with any content in the default slot. */
const props = withDefaults(
  defineProps<{ align?: 'start' | 'center' | 'end'; label?: string; class?: HTMLAttributes['class'] }>(),
  { align: 'start' },
)
const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <PopoverRoot v-model:open="open">
    <PopoverTrigger as-child><slot name="trigger" /></PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        :align="align"
        :side-offset="4"
        :collision-padding="8"
        :aria-label="label"
        :class="cn('z-50 max-h-(--reka-popover-content-available-height) max-w-[calc(100vw-1rem)] overflow-y-auto rounded-lg border bg-popover text-popover-foreground shadow-lg outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0', props.class)"
      >
        <slot />
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
