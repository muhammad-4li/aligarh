<script setup lang="ts">
import { computed } from 'vue'
import { bands } from '../lib'
import type { Band } from '../types'

/** The overall score as a ring, with its band in words. */
const props = defineProps<{ score: number | null; band: Band | null }>()
const RADIUS = 42
const LENGTH = 2 * Math.PI * RADIUS
const drawn = computed(() => (LENGTH * (props.score ?? 0)) / 100)
const label = computed(() => (props.score === null || !props.band ? 'Not enough data for a score' : `Score ${props.score} of 100, ${bands[props.band].label}`))
</script>

<template>
  <div class="flex shrink-0 flex-col items-center gap-1">
    <div class="relative size-24 print:size-20" role="img" :aria-label="label">
      <svg viewBox="0 0 100 100" class="size-full -rotate-90" :class="band ? bands[band].text : 'text-muted-foreground'" aria-hidden="true">
        <circle cx="50" cy="50" :r="RADIUS" fill="none" stroke="currentColor" stroke-width="8" class="opacity-15" />
        <circle v-if="score" cx="50" cy="50" :r="RADIUS" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round" :stroke-dasharray="`${drawn} ${LENGTH}`" />
      </svg>
      <span class="absolute inset-0 grid place-items-center text-3xl font-semibold" aria-hidden="true">{{ score ?? '–' }}</span>
    </div>
    <p class="text-sm font-semibold" aria-hidden="true">{{ band ? bands[band].label : 'Not enough data' }}</p>
  </div>
</template>
