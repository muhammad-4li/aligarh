<script setup lang="ts">
import { Label, type LabelProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

const props = defineProps<LabelProps & { class?: HTMLAttributes['class']; required?: boolean }>()
</script>

<template>
  <Label :for="props.for" :class="cn('text-sm font-medium leading-none', props.class)">
    <slot />
    <span v-if="required" class="ml-0.5 text-danger" aria-hidden="true">*</span>
  </Label>
</template>
