<script setup lang="ts">
import { DropdownMenuItem, type DropdownMenuItemProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

const props = defineProps<DropdownMenuItemProps & { danger?: boolean; class?: HTMLAttributes['class'] }>()
defineEmits<{ select: [event: Event] }>()
</script>

<template>
  <DropdownMenuItem
    :as="as"
    :as-child="asChild"
    :disabled="disabled"
    :text-value="textValue"
    :class="cn(
      'relative flex cursor-default items-center gap-2 rounded-md px-2 py-1.5 text-sm outline-none select-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-muted [&_svg]:size-4 [&_svg]:shrink-0 [&_svg]:text-muted-foreground',
      danger && 'text-danger data-[highlighted]:bg-danger-soft [&_svg]:text-danger',
      props.class,
    )"
    @select="$emit('select', $event)"
  >
    <slot />
  </DropdownMenuItem>
</template>
