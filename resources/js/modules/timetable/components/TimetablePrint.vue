<script setup lang="ts">
import { computed } from 'vue'
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { subjectLoads } from '../lib'
import type { Period } from '../types'
import TimetableMatrix from './TimetableMatrix.vue'

/**
 * One printed timetable (A4 landscape): letterhead, the week as a grid, and a key of subjects with
 * their teachers and periods a week, so the sheet can go on a classroom wall or a staff-room board.
 */
const props = defineProps<{ title: string; subtitle: string; meta?: string[]; periods: Period[]; showClass?: boolean; breakBefore?: boolean }>()
const key = computed(() =>
  subjectLoads(props.periods, (period) => (props.showClass ? `${period.subject.name} · ${[period.class?.name, period.section?.name].filter(Boolean).join(' ')}` : period.subject.name)),
)
const total = computed(() => props.periods.length)
</script>

<template>
  <section :class="['print-landscape print-keep', breakBefore && 'print-break']">
    <PrintLetterhead :title="title" :subtitle="subtitle" :meta="[...(meta ?? []), `${total} ${total === 1 ? 'period' : 'periods'} a week`]" />
    <TimetableMatrix :periods="periods" :show-class="showClass" />
    <table v-if="key.length" class="print-table mt-3">
      <thead>
        <tr>
          <th>{{ showClass ? 'Subject and class' : 'Subject' }}</th>
          <th>{{ showClass ? 'Periods a week' : 'Teacher' }}</th>
          <th v-if="!showClass" class="w-28 text-right">Periods a week</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in key" :key="row.subject">
          <td class="font-medium">{{ row.subject }}</td>
          <td v-if="!showClass">{{ row.teachers.join(', ') || 'Not set' }}</td>
          <td class="text-right tabular-nums">{{ row.periods }}</td>
        </tr>
      </tbody>
    </table>
    <PrintFooter />
  </section>
</template>
