<script setup lang="ts">
import { AvatarFallback, AvatarImage, AvatarRoot } from 'reka-ui'
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'

const props = defineProps<{ name: string; src?: string | null; class?: HTMLAttributes['class'] }>()

/** "Imran Khan" → "IK". */
const initials = computed(() =>
  props.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]!.toUpperCase())
    .join(''),
)
</script>

<template>
  <AvatarRoot :class="cn('relative inline-flex size-9 shrink-0 overflow-hidden rounded-full bg-navy-100 text-navy-800 dark:bg-navy-800 dark:text-navy-100', props.class)">
    <AvatarImage v-if="src" :src="src" :alt="name" class="size-full object-cover" />
    <AvatarFallback class="grid size-full place-items-center text-xs font-semibold" :delay-ms="src ? 300 : 0">{{ initials }}</AvatarFallback>
  </AvatarRoot>
</template>
