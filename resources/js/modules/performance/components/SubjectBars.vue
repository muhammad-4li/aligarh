<script setup lang="ts">
import { computed } from 'vue'
import { Badge } from '@/components/ui'
import { signed, statuses } from '../lib'
import type { SubjectPerformance } from '../types'

/** Each subject's score as a bar with the class average marked on it, and what it means in words. */
const props = defineProps<{ subjects: SubjectPerformance[] }>()
const rows = computed(() => [...props.subjects].sort((a, b) => (b.score ?? -1) - (a.score ?? -1)))
const hint = (row: SubjectPerformance) =>
  [`${row.name}: ${row.score === null ? 'absent' : `${row.score}%`}`, row.class_average !== null ? `class average ${Math.round(row.class_average)}%` : '', row.exams !== null ? `exams ${Math.round(row.exams)}%` : '', row.quizzes !== null ? `quizzes ${Math.round(row.quizzes)}%` : ''].filter(Boolean).join(', ')
</script>

<template>
  <div>
    <ul class="grid gap-3 sm:gap-2 print:gap-0.5">
      <li v-for="row in rows" :key="row.id" class="grid grid-cols-[minmax(0,1fr)_auto_2.75rem] items-center gap-x-3 gap-y-1 text-sm sm:grid-cols-[8.5rem_minmax(0,1fr)_2.75rem_6.75rem]" :title="hint(row)">
        <span class="order-1 truncate">{{ row.name }}</span>
        <div class="relative order-4 col-span-3 h-3 rounded-r-sm bg-muted sm:order-2 sm:col-span-1" aria-hidden="true">
          <div v-if="row.score" class="h-full rounded-r-sm bg-primary" :style="{ width: `${row.score}%` }" />
          <div v-if="row.class_average !== null" class="absolute -inset-y-1 w-1 -translate-x-1/2 border-x border-card bg-foreground print:w-0.5 print:border-0" :style="{ left: `${row.class_average}%` }" />
        </div>
        <span class="order-3 text-right font-medium tabular-nums">{{ row.score === null ? '–' : `${row.score}%` }}<span class="sr-only">, class average {{ row.class_average === null ? 'not known' : `${Math.round(row.class_average)}%` }}</span></span>
        <span class="order-2 sm:order-4">
          <Badge v-if="row.status !== 'steady'" :tone="statuses[row.status].tone"><span v-if="statuses[row.status].mark" aria-hidden="true">{{ statuses[row.status].mark }}</span>{{ statuses[row.status].label }}</Badge>
          <span v-else-if="row.change" class="hidden text-xs text-muted-foreground sm:inline">{{ signed(row.change) }} since last exam</span>
        </span>
      </li>
    </ul>
    <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground print:mt-2" aria-hidden="true">
      <span class="inline-flex items-center gap-1.5"><span class="h-2 w-4 rounded-r-sm bg-primary" />Student</span>
      <span class="inline-flex items-center gap-1.5"><span class="h-3 w-0.5 bg-foreground" />Class average</span>
    </p>
  </div>
</template>
