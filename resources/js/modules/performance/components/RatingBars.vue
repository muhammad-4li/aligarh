<script setup lang="ts">
import type { RatingAverage } from '../types'

/** Average ratings from 1 to 5, one bar for each point. */
defineProps<{ points: RatingAverage[] }>()
</script>

<template>
  <ul class="grid gap-2 print:gap-1.5">
    <li v-for="point in points" :key="point.key" class="grid grid-cols-[7.5rem_minmax(0,1fr)_2rem] items-center gap-3 text-sm">
      <span class="truncate">{{ point.label }}</span>
      <span class="flex gap-0.5" aria-hidden="true">
        <span v-for="step in 5" :key="step" class="h-2.5 flex-1 overflow-hidden bg-muted first:rounded-l-sm last:rounded-r-sm">
          <span class="block h-full bg-gold-500" :style="{ width: `${Math.min(1, Math.max(0, point.average - step + 1)) * 100}%` }" />
        </span>
      </span>
      <span class="text-right font-medium tabular-nums">{{ point.average.toFixed(1) }}<span class="sr-only"> of 5</span></span>
    </li>
  </ul>
</template>
