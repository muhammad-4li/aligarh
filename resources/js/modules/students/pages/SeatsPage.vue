<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { getSeatsReport } from '../api'
import type { SeatsCounts, SeatsRow } from '../types'

/** Seats taken and free in each section, counted as the classic seats report counts them. */
useHead({ title: 'Seats' })
const rows = ref<SeatsRow[]>([])
const session = ref<string | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const report = await getSeatsReport()
    rows.value = report.rows
    session.value = report.session.title
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const sum = (pick: (row: SeatsRow) => number) => rows.value.reduce((total, row) => total + pick(row), 0)
const totals = computed(() => {
  const counts = (key: 'regular' | 'discounted'): SeatsCounts => ({
    before: sum((row) => row[key].before), admitted: sum((row) => row[key].admitted), left: sum((row) => row[key].left), now: sum((row) => row[key].now),
  })
  return { capacity: sum((row) => row.capacity), regular: counts('regular'), discounted: counts('discounted'), studying: sum((row) => row.studying), vacant: sum((row) => row.vacant) }
})
const parts = ['before', 'admitted', 'left', 'now'] as const
const partLabels = { before: 'From before', admitted: 'Admitted', left: 'Left', now: 'Now' }
</script>

<template>
  <div>
    <PageHeader title="Seats" :description="session ? `Session ${session}. Students without and with a fee discount, by section.` : undefined">
      <template #actions>
        <Button v-if="!loading && !error && rows.length" as="a" href="/print/seats-report" target="_blank" rel="noopener" variant="outline"><Printer aria-hidden="true" />Print</Button>
      </template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-64 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The seats could not be counted" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else class="overflow-x-auto">
      <table class="w-full min-w-[56rem] text-sm">
        <caption class="sr-only">Seats by section</caption>
        <thead class="text-xs text-muted-foreground">
          <tr class="border-b">
            <th rowspan="2" class="px-4 py-2 text-left font-medium">Section</th>
            <th rowspan="2" class="px-3 py-2 text-right font-medium">Seats</th>
            <th colspan="4" class="border-l px-3 py-2 text-center font-medium">Without discount</th>
            <th colspan="4" class="border-l px-3 py-2 text-center font-medium">With discount</th>
            <th rowspan="2" class="border-l px-3 py-2 text-right font-medium">Studying</th>
            <th rowspan="2" class="px-4 py-2 text-right font-medium">Free</th>
          </tr>
          <tr class="border-b">
            <th v-for="(part, index) in [...parts, ...parts]" :key="index" class="px-3 py-2 text-right font-medium" :class="index % 4 === 0 && 'border-l'">{{ partLabels[part] }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.section.id" class="border-b last:border-0">
            <th scope="row" class="px-4 py-2 text-left font-medium">{{ row.class.name }} {{ row.section.name }}</th>
            <td class="px-3 py-2 text-right tabular-nums">{{ row.capacity }}</td>
            <td v-for="part in parts" :key="`r-${part}`" class="px-3 py-2 text-right tabular-nums" :class="part === 'before' && 'border-l'">{{ row.regular[part] }}</td>
            <td v-for="part in parts" :key="`d-${part}`" class="px-3 py-2 text-right tabular-nums" :class="part === 'before' && 'border-l'">{{ row.discounted[part] }}</td>
            <td class="border-l px-3 py-2 text-right font-medium tabular-nums">{{ row.studying }}</td>
            <td class="px-4 py-2 text-right tabular-nums" :class="row.vacant < 0 ? 'font-semibold text-danger' : row.vacant === 0 ? 'text-warning' : ''">{{ row.vacant }}</td>
          </tr>
        </tbody>
        <tfoot class="border-t font-semibold">
          <tr>
            <th scope="row" class="px-4 py-2 text-left">Total</th>
            <td class="px-3 py-2 text-right tabular-nums">{{ totals.capacity }}</td>
            <td v-for="part in parts" :key="`tr-${part}`" class="px-3 py-2 text-right tabular-nums" :class="part === 'before' && 'border-l'">{{ totals.regular[part] }}</td>
            <td v-for="part in parts" :key="`td-${part}`" class="px-3 py-2 text-right tabular-nums" :class="part === 'before' && 'border-l'">{{ totals.discounted[part] }}</td>
            <td class="border-l px-3 py-2 text-right tabular-nums">{{ totals.studying }}</td>
            <td class="px-4 py-2 text-right tabular-nums">{{ totals.vacant }}</td>
          </tr>
        </tfoot>
      </table>
    </Card>
  </div>
</template>
