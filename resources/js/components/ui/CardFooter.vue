<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

const props = defineProps<{ class?: HTMLAttributes['class'] }>()
</script>

<template>
  <footer :class="cn('flex items-center justify-end gap-2 border-t px-5 py-4', props.class)"><slot /></footer>
</template>
