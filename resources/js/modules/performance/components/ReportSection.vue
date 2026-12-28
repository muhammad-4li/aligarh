<script setup lang="ts">
/** A titled block of a report. It is kept on one page unless it is a long list. */
defineProps<{ title: string; note?: string; long?: boolean }>()
</script>

<template>
  <section :class="['min-w-0', !long && 'print-keep']">
    <h2 class="text-sm font-semibold">{{ title }}</h2>
    <p v-if="note" class="mt-0.5 text-xs text-muted-foreground">{{ note }}</p>
    <div class="mt-3 print:mt-2"><slot /></div>
  </section>
</template>
