<script setup lang="ts">
/** Averages compared as bars, best first, with a note beside each. */
defineProps<{ rows: Array<{ key: number | string; label: string; value: number | null; note?: string }> }>()
</script>

<template>
  <ul class="grid gap-2 print:gap-1.5">
    <li v-for="row in rows" :key="row.key" class="grid grid-cols-[7.5rem_minmax(0,1fr)_2.75rem] items-center gap-x-3 text-sm sm:grid-cols-[9rem_minmax(0,1fr)_2.75rem_auto]">
      <span class="truncate" :title="row.label"><slot name="label" :row="row">{{ row.label }}</slot></span>
      <span class="h-3 rounded-r-sm bg-muted" aria-hidden="true"><span v-if="row.value" class="block h-full rounded-r-sm bg-primary" :style="{ width: `${row.value}%` }" /></span>
      <span class="text-right font-medium tabular-nums">{{ row.value === null ? '–' : `${Math.round(row.value)}%` }}</span>
      <span class="hidden min-w-44 text-xs text-muted-foreground sm:block print:min-w-40">{{ row.note }}</span>
    </li>
  </ul>
</template>
