<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

/**
 * A date as YYYY-MM-DD (the API format). Uses the browser's own date picker, which is accessible
 * and works well on phones.
 */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ min?: string; max?: string; class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()
</script>

<template>
  <input
    v-bind="$attrs"
    type="date"
    :min="min"
    :max="max"
    :value="model ?? ''"
    :class="cn(fieldClass, 'tabular-nums', props.class)"
    @input="model = ($event.target as HTMLInputElement).value || null"
  />
</template>
