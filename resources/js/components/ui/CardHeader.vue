<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

const props = defineProps<{ title?: string; description?: string; class?: HTMLAttributes['class'] }>()
</script>

<template>
  <header :class="cn('flex flex-wrap items-start justify-between gap-3 px-5 pt-5', props.class)">
    <div class="grid gap-1">
      <h2 v-if="title" class="text-base font-semibold leading-tight">{{ title }}</h2>
      <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
      <slot />
    </div>
    <div v-if="$slots.actions" class="flex items-center gap-2"><slot name="actions" /></div>
  </header>
</template>
