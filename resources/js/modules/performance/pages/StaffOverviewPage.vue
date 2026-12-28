<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Card, CardContent, Select } from '@/components/ui'
import { getStaffOverview } from '../api'
import BandSpread from '../components/BandSpread.vue'
import ReportPage from '../components/ReportPage.vue'
import ReportSection from '../components/ReportSection.vue'
import StatTile from '../components/StatTile.vue'
import { bands, percent, scoreNote, signed, staffParts } from '../lib'
import type { StaffKind, StaffOverviewLine } from '../types'
import { useReport } from '../useReport'

/** All teachers or employees side by side (T3). */
const props = defineProps<{ kind: StaffKind }>()
const { data, loading, error, reload, dates, sameDates } = useReport((query) => getStaffOverview(props.kind, { from: query.from, to: query.to }), () => props.kind)
const teachers = computed(() => props.kind === 'teacher')
const title = computed(() => (teachers.value ? 'Teachers overview' : 'Employees overview'))

type Order = 'name' | 'score' | 'attendance' | 'appraisal'
const order = ref<Order>('name')
const orders = [{ value: 'name', label: 'By name' }, { value: 'score', label: 'Best score first' }, { value: 'attendance', label: 'Lowest attendance first' }, { value: 'appraisal', label: 'Best appraisal first' }] as const
const people = computed(() => {
  const rows = [...(data.value?.people ?? [])]
  const by = (value: (row: StaffOverviewLine) => number | null, direction: 1 | -1) => rows.sort((a, b) => {
    const [x, y] = [value(a), value(b)]
    return x === null || y === null ? Number(x === null) - Number(y === null) : (x - y) * direction
  })
  if (order.value === 'score') return by((row) => row.score, -1)
  if (order.value === 'attendance') return by((row) => row.parts.attendance, 1)
  if (order.value === 'appraisal') return by((row) => row.parts.appraisal, -1)
  return rows
})
const low = (row: StaffOverviewLine) => row.parts.attendance !== null && row.parts.attendance < data.value!.rules.attendance.low
const weights = computed(() => (teachers.value ? data.value!.rules.teacher_weights : data.value!.rules.employee_weights))
</script>

<template>
  <ReportPage v-model:dates="dates" :title="title" :loading="loading" :error="error" :period="data?.period" landscape :empty="!data?.people.length" @retry="reload">
    <template #filters><Select v-model="order" :options="orders as never" aria-label="Order" class="w-52" /></template>
    <Card v-if="data && !data.people.length"><EmptyState :title="teachers ? 'No teachers' : 'No employees'" description="No one had joined by the end of this period." /></Card>
    <Card v-else-if="data" class="print:border-0">
      <CardContent class="grid gap-7 print:gap-5 print:p-px">
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <StatTile label="Average score" :value="data.average === null ? '–' : String(data.average)" note="of 100" />
          <StatTile :label="teachers ? 'Teachers' : 'Employees'" :value="String(data.people.length)" />
          <StatTile label="Attendance" :value="percent(data.attendance)" />
          <StatTile label="Appraised" :value="`${data.appraised} of ${data.people.length}`" note="in this period" />
        </dl>
        <ReportSection title="How they are doing"><BandSpread :counts="data.bands" /></ReportSection>
        <ReportSection :title="teachers ? 'All teachers' : 'All employees'" :note="teachers ? 'Results: the average of their subjects, and how far it is above or below the same classes in other subjects.' : undefined" long>
          <div class="overflow-x-auto">
            <table class="print-table">
              <thead>
                <tr>
                  <th>{{ teachers ? 'Teacher' : 'Employee' }}</th><th v-if="!teachers">Job</th><th class="!text-right">Appraisal</th><th class="!text-right">Attendance</th><th class="!text-right">Absent</th><th class="!text-right">On leave</th>
                  <template v-if="teachers"><th class="!text-right">Periods a week</th><th class="!text-right">Results</th><th class="!text-right">Difference</th><th class="!text-right">Passed</th><th class="!text-right">Records kept</th></template>
                  <th class="!text-right">Score</th><th>Result</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in people" :key="row.person.id">
                  <td><RouterLink :to="{ name: `performance-${kind}`, params: { id: row.person.id }, query: sameDates }" class="font-medium whitespace-nowrap hover:underline">{{ row.person.name }}</RouterLink></td>
                  <td v-if="!teachers">{{ row.person.job ?? '–' }}</td>
                  <td class="!text-right">{{ row.parts.appraisal?.toFixed(1) ?? '–' }}</td>
                  <td class="!text-right whitespace-nowrap" :class="low(row) && 'font-semibold'">{{ percent(row.parts.attendance) }}<template v-if="low(row)"><span class="ml-0.5 text-[0.7em] text-danger" aria-hidden="true">▼</span><span class="sr-only"> (low)</span></template></td>
                  <td class="!text-right">{{ row.absent ?? '–' }}</td><td class="!text-right">{{ row.leave ?? '–' }}</td>
                  <template v-if="teachers">
                    <td class="!text-right">{{ row.periods || '–' }}</td><td class="!text-right">{{ percent(row.average) }}</td>
                    <td class="!text-right">{{ row.average === null || row.others === null ? '–' : signed(row.average - row.others) }}</td>
                    <td class="!text-right">{{ percent(row.pass_rate) }}</td><td class="!text-right">{{ percent(row.parts.records) }}</td>
                  </template>
                  <td class="!text-right font-semibold">{{ row.score ?? '–' }}</td><td class="whitespace-nowrap">{{ row.band ? bands[row.band].label : 'Not enough data' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
        <p class="text-xs text-muted-foreground">{{ scoreNote(weights, undefined, staffParts) }} A part with no data is left out. {{ teachers ? 'A score needs an appraisal or marks.' : 'A score needs an appraisal.' }}</p>
      </CardContent>
    </Card>
  </ReportPage>
</template>
