<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import { fieldClass } from './variants'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()
</script>

<template>
  <textarea v-model="model" v-bind="$attrs" :class="cn(fieldClass, 'h-auto min-h-20 resize-y', props.class)" />
</template>
