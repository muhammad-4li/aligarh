<script setup lang="ts">
import type { Component } from 'vue'
import Card from '@/components/ui/Card.vue'

/** A number with its label; `href` makes the whole card a link. */
defineProps<{ label: string; value: string | number; icon: Component; hint?: string; href?: string }>()
</script>

<template>
  <Card class="group relative transition-shadow focus-within:ring-2 focus-within:ring-ring hover:shadow-md">
    <component :is="href ? 'a' : 'div'" :href="href" class="flex items-center gap-4 p-5 focus:outline-none">
      <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-navy-50 text-primary dark:bg-navy-800/60">
        <component :is="icon" class="size-5" aria-hidden="true" />
      </span>
      <span class="min-w-0">
        <span class="block text-sm text-muted-foreground">{{ label }}</span>
        <span class="block text-2xl font-semibold tracking-tight tabular-nums">{{ value }}</span>
        <span v-if="hint" class="block truncate text-xs text-muted-foreground">{{ hint }}</span>
      </span>
    </component>
  </Card>
</template>
