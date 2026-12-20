<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import { fieldClass } from './variants'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ class?: HTMLAttributes['class'] }>()
const model = defineModel<string | number | null>()
</script>

<template>
  <input v-model="model" v-bind="$attrs" :class="cn(fieldClass, props.class)" />
</template>
