<script setup lang="ts">
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import { monthLabels, useChartTheme } from '@/lib/charts'
import { formatMoney } from '@/lib/money'
import ChartCard from './ChartCard.vue'

const props = defineProps<{ months: string[]; byType: Array<{ type: string; amounts: string[]; total: string }>; total: string }>()
const theme = useChartTheme()

const data = computed(() => ({
  labels: monthLabels(props.months),
  datasets: props.byType.map((type, index) => ({
    label: type.type,
    data: type.amounts.map(Number),
    backgroundColor: theme.value.series[(index + 1) % theme.value.series.length],
    borderRadius: 3,
    maxBarThickness: 22,
  })),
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
    x: { stacked: true, grid: { display: false }, ticks: { color: theme.value.text } },
    y: { stacked: true, grid: { color: theme.value.grid }, border: { display: false }, ticks: { color: theme.value.text, callback: (value: string | number) => formatMoney(value) } },
  },
}))

const summary = computed(() => `Expenses this session: ${formatMoney(props.total)}. ` + props.byType.map((t) => `${t.type} ${formatMoney(t.total)}`).join(', '))
</script>

<template>
  <ChartCard title="Expenses by month" :description="`${formatMoney(total)} this session`" :summary="summary" :empty="byType.length === 0" empty-text="No expenses recorded in this session yet">
    <Bar :data="data" :options="options" />
  </ChartCard>
</template>
