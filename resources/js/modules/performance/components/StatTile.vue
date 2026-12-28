<script setup lang="ts">
/** One figure with its name and a short explanation. */
defineProps<{ label: string; value: string; note?: string }>()
</script>

<template>
  <div class="min-w-0 rounded-md border px-4 py-3 print:px-3 print:py-2">
    <dt class="text-xs text-muted-foreground">{{ label }}</dt>
    <dd class="mt-0.5 text-2xl leading-tight font-semibold print:text-xl">{{ value }}</dd>
    <dd v-if="note" class="mt-0.5 text-xs text-muted-foreground">{{ note }}</dd>
  </div>
</template>
