<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Card, CardContent } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { getAttendanceAnalysis } from '../api'
import ClassPicker from '../components/ClassPicker.vue'
import PercentColumns from '../components/PercentColumns.vue'
import ReportPage from '../components/ReportPage.vue'
import ReportSection from '../components/ReportSection.vue'
import StatTile from '../components/StatTile.vue'
import { percent } from '../lib'
import type { AttendanceTotals } from '../types'
import { useReport } from '../useReport'

/** Student attendance (S5): by class, month and weekday, and who misses most. */
const { data, loading, error, reload, query, change, dates, sameDates } = useReport((q) => getAttendanceAnalysis({ from: q.from, to: q.to, class_id: q.class_id }))
const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
const hint = (name: string, row: AttendanceTotals) => `${name}: ${row.present.toLocaleString()} present, ${row.absent.toLocaleString()} absent, ${row.leave.toLocaleString()} on leave`
const months = computed(() => (data.value?.months ?? []).map((row) => ({ label: formatDate(`${row.month}-01`, 'MMM'), percent: row.percent, hint: hint(formatDate(`${row.month}-01`, 'MMMM YYYY'), row) })))
const weekdays = computed(() => (data.value?.weekdays ?? []).map((row) => ({ label: DAYS[row.weekday - 1]!, percent: row.percent, hint: hint(DAYS[row.weekday - 1]!, row) })))
const share = (part: number) => {
  const value = data.value?.total.days ? (part / data.value.total.days) * 100 : null
  return value && value < 0.5 ? 'Under 1%' : percent(value)
}
const classes = computed(() => [...(data.value?.classes ?? [])].sort((a, b) => (a.percent ?? 0) - (b.percent ?? 0)))
const className = computed(() => (query.value.class_id ? data.value?.classes[0]?.name : undefined))
</script>

<template>
  <ReportPage v-model:dates="dates" title="Attendance analysis" :subject="className" :loading="loading" :error="error" :period="data?.period" :empty="!data?.total.days" @retry="reload">
    <template #filters><ClassPicker :class-id="query.class_id" @change="(value) => change({ class: value })" /></template>
    <Card v-if="data && !data.total.days"><EmptyState title="No attendance" description="No attendance was marked in this period." /></Card>
    <Card v-else-if="data" class="print:border-0">
      <CardContent class="grid gap-7 print:gap-5 print:p-px">
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <StatTile label="Attendance" :value="percent(data.total.percent)" :note="`${data.total.days.toLocaleString()} marks`" />
          <StatTile label="Absent without leave" :value="share(data.total.absent)" :note="`${data.total.absent.toLocaleString()} marks`" />
          <StatTile label="On leave" :value="share(data.total.leave)" :note="`${data.total.leave.toLocaleString()} marks`" />
          <StatTile :label="`Students under ${data.rules.attendance.low}%`" :value="String(data.low_count)" />
        </dl>
        <div class="grid gap-7 sm:grid-cols-[3fr_2fr]">
          <ReportSection title="By month"><PercentColumns :columns="months" :limit="data.rules.attendance.low" /></ReportSection>
          <ReportSection title="By weekday"><PercentColumns :columns="weekdays" :limit="data.rules.attendance.low" /></ReportSection>
        </div>
        <ReportSection v-if="!query.class_id" title="Classes, lowest attendance first" long>
          <div class="overflow-x-auto">
            <table class="print-table">
              <thead><tr><th>Class</th><th class="!text-right">Present</th><th class="!text-right">Absent without leave</th><th class="!text-right">On leave</th><th class="!text-right">Attendance</th></tr></thead>
              <tbody>
                <tr v-for="row in classes" :key="row.id">
                  <td><RouterLink :to="{ name: 'performance-attendance', query: { ...sameDates, class: row.id } }" class="font-medium hover:underline">{{ row.name }}</RouterLink></td>
                  <td class="!text-right">{{ row.present.toLocaleString() }}</td><td class="!text-right">{{ row.absent.toLocaleString() }}</td><td class="!text-right">{{ row.leave.toLocaleString() }}</td>
                  <td class="!text-right font-semibold">{{ percent(row.percent) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
        <ReportSection :title="`Students under ${data.rules.attendance.low}%`" :note="data.low_count > data.low.length ? `The ${data.low.length} lowest of ${data.low_count}.` : data.low_count ? undefined : 'No student is under the limit.'" long>
          <div v-if="data.low.length" class="overflow-x-auto">
            <table class="print-table">
              <thead><tr><th>Student</th><th>Class</th><th class="!text-right">Absent without leave</th><th class="!text-right">On leave</th><th class="!text-right">Attendance</th></tr></thead>
              <tbody>
                <tr v-for="row in data.low" :key="row.id">
                  <td><RouterLink :to="{ name: 'performance-student', params: { id: row.id }, query: sameDates }" class="font-medium hover:underline">{{ row.name }}</RouterLink></td>
                  <td>{{ row.class }}</td><td class="!text-right">{{ row.absent }}</td><td class="!text-right">{{ row.leave }}</td><td class="!text-right font-semibold">{{ percent(row.percent) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
      </CardContent>
    </Card>
  </ReportPage>
</template>
