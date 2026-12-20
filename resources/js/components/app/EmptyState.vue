<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ title: string; description?: string; icon?: Component }>()
</script>

<template>
  <div class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center">
    <span v-if="icon" class="grid size-12 place-items-center rounded-full bg-navy-50 text-primary dark:bg-navy-800/60">
      <component :is="icon" class="size-6" aria-hidden="true" />
    </span>
    <div class="max-w-sm">
      <p class="font-medium">{{ title }}</p>
      <p v-if="description" class="mt-1 text-sm text-muted-foreground">{{ description }}</p>
    </div>
    <div v-if="$slots.default" class="mt-2 flex gap-2"><slot /></div>
  </div>
</template>
