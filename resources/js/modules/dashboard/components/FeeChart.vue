<script setup lang="ts">
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import { monthLabels, useChartTheme } from '@/lib/charts'
import { formatMoney } from '@/lib/money'
import ChartCard from './ChartCard.vue'

const props = defineProps<{ months: string[]; collected: string[]; billed: string[]; total: string }>()
const theme = useChartTheme()

const empty = computed(() => [...props.collected, ...props.billed].every((amount) => Number(amount) === 0))

const data = computed(() => ({
  labels: monthLabels(props.months),
  datasets: [
    { label: 'Billed', data: props.billed.map(Number), backgroundColor: theme.value.grid, borderRadius: 4, maxBarThickness: 22 },
    { label: 'Collected', data: props.collected.map(Number), backgroundColor: theme.value.series[0], borderRadius: 4, maxBarThickness: 22 },
  ],
}))

const options = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  interaction: { mode: 'index' as const, intersect: false },
  plugins: {
    legend: { position: 'bottom' as const, labels: { color: theme.value.text, usePointStyle: true, boxWidth: 8 } },
    tooltip: { callbacks: { label: (item: { dataset: { label?: string }; parsed: { y: number | null } }) => `${item.dataset.label}: ${formatMoney(item.parsed.y ?? 0)}` } },
  },
  scales: {
    x: { grid: { display: false }, ticks: { color: theme.value.text } },
    y: { grid: { color: theme.value.grid }, border: { display: false }, ticks: { color: theme.value.text, callback: (value: string | number) => formatMoney(value) } },
  },
}))

const summary = computed(() => `Fees collected this session: ${formatMoney(props.total)}.`)
</script>

<template>
  <ChartCard title="Fees by month" description="Billed in the invoice month, collected in the month it was paid" :summary="summary" :empty="empty" empty-text="No fees billed or collected in this session yet">
    <Bar :data="data" :options="options" />
  </ChartCard>
</template>
