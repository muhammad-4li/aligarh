<script setup lang="ts">
import { TooltipContent, TooltipPortal, TooltipRoot, TooltipTrigger } from 'reka-ui'

/** Wrap one focusable element. Needs <TooltipProvider> once at the app root (App.vue). */
withDefaults(defineProps<{ text: string; side?: 'top' | 'right' | 'bottom' | 'left'; disabled?: boolean }>(), { side: 'top' })
</script>

<template>
  <TooltipRoot :disabled="disabled">
    <TooltipTrigger as-child><slot /></TooltipTrigger>
    <TooltipPortal>
      <TooltipContent
        :side="side"
        :side-offset="6"
        class="z-50 rounded-md bg-navy-900 px-2.5 py-1.5 text-xs text-white shadow-md data-[state=delayed-open]:animate-in data-[state=delayed-open]:fade-in-0 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 dark:bg-navy-100 dark:text-navy-950"
      >
        {{ text }}
      </TooltipContent>
    </TooltipPortal>
  </TooltipRoot>
</template>
