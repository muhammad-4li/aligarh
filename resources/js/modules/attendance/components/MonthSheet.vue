<script setup lang="ts">
import { CalendarRange, Printer, RefreshCw, TriangleAlert, Users } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { cn } from '@/lib/cn'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { getReport } from '../api'
import type { AttendanceKindConfig } from '../kinds'
import type { AttendanceReport, Mark, ReportRow } from '../types'

/** A month on one sheet: a column per day, P / A / L in each cell, and totals. Choose landscape when printing. */
const props = defineProps<{ config: AttendanceKindConfig; query: { month: string; class_id?: number; section_id?: number } | null; heading: string }>()

const report = ref<AttendanceReport | null>(null)
const loading = ref(false)
const error = ref<ApiError | null>(null)

let request = 0
async function load(): Promise<void> {
  const query = props.query
  if (!query) {
    report.value = null
    return
  }
  const mine = ++request
  loading.value = true
  error.value = null
  try {
    const result = await getReport(props.config.kind, query)
    if (mine === request) report.value = result
  } catch (failure) {
    if (mine === request) {
      error.value = toApiError(failure)
      report.value = null
    }
  } finally {
    if (mine === request) loading.value = false
  }
}
watch(() => JSON.stringify(props.query), load, { immediate: true })

const letters: Record<Mark, { short: string; class: string }> = {
  present: { short: 'P', class: 'text-success' },
  absent: { short: 'A', class: 'bg-danger-soft text-danger' },
  leave: { short: 'L', class: 'bg-warning-soft text-warning' },
}
function percent(row: ReportRow): string {
  const marked = row.present + row.absent + row.leave
  return marked ? `${Math.round((row.present / marked) * 100)}%` : '–'
}
const totals = computed(() => {
  const rows = report.value?.people ?? []
  return report.value?.days.map((day) => rows.filter((row) => row.marks[day.day] === 'present').length) ?? []
})
function print(): void {
  window.print()
}
const title = computed(() => (report.value ? `${props.heading}, ${dayjs(`${report.value.month}-01`).format('MMMM YYYY')}` : props.heading))
</script>

<template>
  <div class="grid gap-4">
    <Card v-if="!query">
      <EmptyState :icon="Users" title="Choose a class" description="Pick the class (and section, if you like) to see its month." />
    </Card>

    <Skeleton v-else-if="loading && !report" class="h-80 rounded-lg" aria-busy="true" />

    <Card v-else-if="error">
      <EmptyState :icon="error.status === 422 ? CalendarRange : TriangleAlert" title="The month could not be shown" :description="error.message">
        <Button v-if="error.status !== 422" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="report && !report.people.length">
      <EmptyState :icon="Users" :title="`No ${config.one}s on this list`" description="Nobody was on the list in this month." />
    </Card>

    <template v-else-if="report">
      <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
          <span><b class="text-success">P</b> present</span>
          <span><b class="text-danger">A</b> absent</span>
          <span><b class="text-warning">L</b> on leave</span>
          <span><span class="inline-block size-3 rounded-sm bg-muted align-middle" /> Saturday and Sunday</span>
        </p>
        <Button variant="outline" @click="print"><Printer aria-hidden="true" />Print</Button>
      </div>

      <div class="print-landscape">
      <PrintLetterhead title="Attendance register" :subtitle="title" :meta="[`${report.people.length} on the list`, 'P present · A absent · L on leave · shaded: weekend']" />

      <Card class="overflow-x-auto print:overflow-visible print:rounded-none print:border-0">
        <table class="w-full border-collapse text-xs tabular-nums print:text-[8pt] print:[&_td]:border print:[&_td]:border-neutral-400 print:[&_th]:border print:[&_th]:border-neutral-400" :aria-label="title">
          <thead>
            <tr class="border-b bg-muted/50">
              <th scope="col" class="sticky left-0 z-10 min-w-44 bg-card px-3 py-2 text-left text-sm font-medium">Name</th>
              <th
                v-for="day in report.days"
                :key="day.day"
                scope="col"
                :class="cn('w-7 min-w-7 px-0.5 py-1 text-center font-medium', day.weekend && 'bg-muted text-muted-foreground')"
                :title="formatDate(day.date, 'dddd D MMMM')"
              >
                <span class="block text-[10px] font-normal text-muted-foreground">{{ dayjs(day.date).format('dd') }}</span>{{ day.day }}
              </th>
              <th scope="col" class="px-2 text-center font-medium text-success">P</th>
              <th scope="col" class="px-2 text-center font-medium text-danger">A</th>
              <th scope="col" class="px-2 text-center font-medium text-warning">L</th>
              <th scope="col" class="px-2 text-right font-medium">Present</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in report.people" :key="row.id" class="border-b last:border-b-0">
              <th scope="row" class="sticky left-0 z-10 bg-card px-3 py-1.5 text-left font-normal">
                <span class="block truncate text-sm font-medium">{{ row.name }}</span>
                <span v-if="row.detail" class="block truncate text-muted-foreground">{{ row.detail }}</span>
              </th>
              <td
                v-for="day in report.days"
                :key="day.day"
                :class="cn('text-center font-semibold', row.marks[day.day] ? letters[row.marks[day.day]!].class : day.weekend && 'bg-muted')"
              >
                {{ row.marks[day.day] ? letters[row.marks[day.day]!].short : '' }}
              </td>
              <td class="px-2 text-center">{{ row.present }}</td>
              <td class="px-2 text-center">{{ row.absent }}</td>
              <td class="px-2 text-center">{{ row.leave }}</td>
              <td class="px-2 text-right font-medium">{{ percent(row) }}</td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="border-t bg-muted/50">
              <th scope="row" class="sticky left-0 z-10 bg-card px-3 py-1.5 text-left text-sm font-medium">Present each day</th>
              <td v-for="(count, index) in totals" :key="index" class="text-center text-muted-foreground">{{ count || '' }}</td>
              <td colspan="4" />
            </tr>
          </tfoot>
        </table>
      </Card>
      <div class="mt-10 hidden grid-cols-2 gap-16 text-center text-[9pt] print:grid">
        <p class="border-t border-black pt-1">Class teacher</p>
        <p class="border-t border-black pt-1">Principal</p>
      </div>
      <PrintFooter />
      </div>
    </template>
  </div>
</template>

