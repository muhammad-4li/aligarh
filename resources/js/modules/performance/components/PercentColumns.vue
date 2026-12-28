<script setup lang="ts">
import { computed } from 'vue'

/** A column a month (or weekday) in percent. Columns under the limit say so with a mark, not only a colour. */
const props = defineProps<{ columns: Array<{ label: string; percent: number | null; hint?: string }>; limit?: number }>()
const low = (value: number | null) => props.limit !== undefined && value !== null && value < props.limit
const anyLow = computed(() => props.columns.some((column) => low(column.percent)))
</script>

<template>
  <div>
    <ol class="flex items-end gap-2">
      <li v-for="column in columns" :key="column.label" class="flex max-w-16 min-w-0 flex-1 flex-col items-center gap-1 text-xs" :title="column.hint">
        <span class="whitespace-nowrap tabular-nums">{{ column.percent === null ? '–' : `${Math.round(column.percent)}%` }}<template v-if="low(column.percent)"><span class="text-[0.7em] text-danger" aria-hidden="true">▼</span><span class="sr-only"> (low)</span></template></span>
        <span class="flex h-20 w-full max-w-6 items-end bg-muted print:h-16" aria-hidden="true">
          <span class="w-full rounded-t-sm" :class="low(column.percent) ? 'bg-danger' : 'bg-primary'" :style="{ height: `${column.percent ?? 0}%` }" />
        </span>
        <span class="text-muted-foreground">{{ column.label }}</span>
      </li>
    </ol>
    <p v-if="anyLow" class="mt-2 text-xs text-muted-foreground"><span class="text-danger" aria-hidden="true">▼</span> Below {{ limit }}%</p>
  </div>
</template>
