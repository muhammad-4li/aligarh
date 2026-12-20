<script setup lang="ts">
import { X } from '@lucide/vue'
import {
  DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, VisuallyHidden,
} from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

/** A panel that slides in from a side: filters, quick edit, the phone menu. */
const props = withDefaults(
  defineProps<{ title: string; description?: string; side?: 'left' | 'right'; hideTitle?: boolean; class?: HTMLAttributes['class'] }>(),
  { side: 'right' },
)
const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <DialogRoot v-model:open="open">
    <slot name="trigger" />
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-50 bg-navy-950/50 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=closed]:animate-out data-[state=closed]:fade-out-0" />
      <DialogContent
        :class="cn(
          'fixed inset-y-0 z-50 flex w-[min(22rem,calc(100%-3rem))] flex-col bg-popover text-popover-foreground shadow-xl data-[state=open]:animate-in data-[state=closed]:animate-out',
          side === 'left'
            ? 'left-0 border-r data-[state=open]:slide-in-from-left data-[state=closed]:slide-out-to-left'
            : 'right-0 border-l data-[state=open]:slide-in-from-right data-[state=closed]:slide-out-to-right',
          props.class,
        )"
      >
        <VisuallyHidden v-if="hideTitle" as-child>
          <DialogTitle>{{ title }}</DialogTitle>
        </VisuallyHidden>
        <div v-else class="grid gap-1 border-b p-5 pr-12">
          <DialogTitle class="text-base font-semibold">{{ title }}</DialogTitle>
          <DialogDescription v-if="description" class="text-sm text-muted-foreground">{{ description }}</DialogDescription>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto"><slot /></div>
        <DialogClose class="absolute top-4 right-4 rounded-md p-1 text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Close">
          <X class="size-4" aria-hidden="true" />
        </DialogClose>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
