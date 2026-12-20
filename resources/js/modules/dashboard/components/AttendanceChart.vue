<script setup lang="ts">
import { computed } from 'vue'
import { Line } from 'vue-chartjs'
import { monthLabels, useChartTheme } from '@/lib/charts'
import ChartCard from './ChartCard.vue'

const props = defineProps<{ months: string[]; trend: { students: Array<number | null>; teachers: Array<number | null>; employees: Array<number | null> } }>()
const theme = useChartTheme()

const series = [
  { key: 'students', label: 'Students' },
  { key: 'teachers', label: 'Teachers' },
  { key: 'employees', label: 'Employees' },
] as const

const empty = computed(() => series.every((s) => props.trend[s.key].every((value) => value === null)))

const data = computed(() => ({
  labels: monthLabels(props.months),
  datasets: series.map((s, index) => ({
    label: s.label,
    data: props.trend[s.key],
    borderColor: theme.value.series[index],
    backgroundColor: theme.value.series[index],
    tension: 0.35,
    spanGaps: true,
    pointRadius: 3,
  })),
}))

const options = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  interaction: { mode: 'index' as const, intersect: false },
  plugins: {
    legend: { position: 'bottom' as const, labels: { color: theme.value.text, usePointStyle: true, boxWidth: 8 } },
    tooltip: { callbacks: { label: (item: { dataset: { label?: string }; parsed: { y: number | null } }) => `${item.dataset.label}: ${item.parsed.y ?? '–'}% present` } },
  },
  scales: {
    x: { grid: { display: false }, ticks: { color: theme.value.text } },
    y: { min: 0, max: 100, grid: { color: theme.value.grid }, border: { display: false }, ticks: { color: theme.value.text, callback: (value: string | number) => `${value}%` } },
  },
}))

const summary = computed(() => {
  const last = (values: Array<number | null>) => [...values].reverse().find((value) => value !== null)
  return series.map((s) => `${s.label}: ${last(props.trend[s.key]) ?? 'no'}% present in the latest month marked`).join('. ')
})
</script>

<template>
  <ChartCard title="Attendance by month" description="Share present of the days marked" :summary="summary" :empty="empty" empty-text="No attendance marked in this session yet">
    <Line :data="data" :options="options" />
  </ChartCard>
</template>
