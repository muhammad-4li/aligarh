<script setup lang="ts">
import { FileSpreadsheet, Pencil, Plus } from '@lucide/vue'
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import NumberRangeInput, { type NumberRangeValue } from '@/components/app/NumberRangeInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, Card, CardContent, CardHeader, Label, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { ALL, anyOption, filterSetter, numberTag, tagList } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { expenseTotal, getExpenseSummary, listExpenses } from '../api'
import ExpenseFormDialog from '../components/ExpenseFormDialog.vue'
import { EXPENSE_TYPES, type Expense, type ExpenseSummary } from '../types'

/** The school's expenses with a summary by kind for any period. */
const auth = useAuthStore()
const table = useTable(listExpenses, { defaultSort: '-date' })
const { state } = table

const typeOptions = [anyOption('All kinds'), ...EXPENSE_TYPES.map((value) => ({ value, label: value }))]
const set = filterSetter(state)

const tags = computed(() => {
  const on = state.filters
  return tagList(
    numberTag('Amount', ['amount_from', 'amount_to'], on.amount_from, on.amount_to, formatMoney),
  )
})

const formOpen = ref(false)
const editing = ref<Expense | null>(null)
function openForm(expense: Expense | null): void {
  editing.value = expense
  formOpen.value = true
}
function onSaved(): void {
  void table.load()
  void loadSummary()
}

const columns: Column[] = [
  { key: 'date', label: 'Date', sort: true },
  { key: 'description', label: 'For', primary: true },
  { key: 'type', label: 'Kind', class: 'hidden md:table-cell' },
  { key: 'amount', label: 'Amount', sort: true, align: 'right' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Expense & Record<string, unknown>>)
const description = computed(() => {
  const total = table.meta.value?.total
  if (total === undefined) return undefined
  return `${total.toLocaleString()} ${total === 1 ? 'expense' : 'expenses'}${expenseTotal.value ? `, ${formatMoney(expenseTotal.value)} in all` : ''}`
})

// Summary by kind for a period (classic "Summary" tab).
const period = reactive({ from: dayjs().startOf('month').format('YYYY-MM-DD') as string | null, to: dayjs().format('YYYY-MM-DD') as string | null })
const summary = ref<ExpenseSummary | null>(null)
const summaryError = ref<string | null>(null)
async function loadSummary(): Promise<void> {
  if (!auth.can('expense.summary') || !period.from || !period.to) return
  if (period.to < period.from) {
    summaryError.value = 'The last day is before the first day.'
    return
  }
  try {
    summaryError.value = null
    summary.value = await getExpenseSummary({ from: period.from, to: period.to })
  } catch (failure) {
    summaryError.value = toApiError(failure).message
  }
}
watch(() => [period.from, period.to], loadSummary, { immediate: true })
const largest = computed(() => Math.max(1, ...(summary.value?.by_type.map((row) => Number(row.amount)) ?? [])))
</script>

<template>
  <div>
    <PageHeader title="Expenses" :description="description">
      <template #actions>
        <Button v-if="auth.can('expense.add')" as-child variant="outline"><RouterLink :to="{ name: 'import-expenses' }"><FileSpreadsheet aria-hidden="true" />Add many</RouterLink></Button>
        <Button v-if="auth.can('expense.add')" @click="openForm(null)"><Plus aria-hidden="true" />Record an expense</Button>
      </template>
    </PageHeader>

    <Card v-if="auth.can('expense.summary')" class="mb-4">
      <CardHeader title="Summary" description="What was spent on each kind of expense in a period." />
      <CardContent class="grid gap-4 md:grid-cols-[auto_1fr] md:items-start">
        <div class="grid gap-1.5">
          <Label for="summary-period">Period</Label>
          <DateRangeInput id="summary-period" :model-value="period" label="Period" :clearable="false" class="w-60" @update:model-value="(range) => Object.assign(period, range)" />
        </div>
        <p v-if="summaryError" class="text-sm text-danger" role="alert">{{ summaryError }}</p>
        <div v-else-if="summary" class="grid gap-2 text-sm" aria-live="polite">
          <div v-for="row in summary.by_type" :key="row.type" class="grid grid-cols-[7rem_1fr_7rem] items-center gap-3">
            <span>{{ row.type }}</span>
            <span class="h-2 rounded-full bg-muted" aria-hidden="true"><span class="block h-2 rounded-full bg-primary" :style="{ width: `${(Number(row.amount) / largest) * 100}%` }" /></span>
            <span class="text-right tabular-nums">{{ formatMoney(row.amount) }}</span>
          </div>
          <div class="grid grid-cols-[7rem_1fr_7rem] gap-3 border-t pt-2 font-semibold">
            <span>Total</span><span class="text-muted-foreground">{{ summary.count }} {{ summary.count === 1 ? 'expense' : 'expenses' }}</span><span class="text-right tabular-nums">{{ formatMoney(summary.total) }}</span>
          </div>
        </div>
      </CardContent>
    </Card>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Expenses"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No expenses yet"
      empty-description="Record salaries, bills and other spending here to see where the money goes."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Words in the description"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.type ?? ALL" :options="typeOptions" class="w-36" aria-label="Kind" @update:model-value="(value) => set({ type: value })" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Dates" class="w-60" @update:model-value="(range: DateRangeValue) => set({ from: range.from, to: range.to })" />

          <template #more>
            <FormField v-slot="f" label="Amount">
              <NumberRangeInput :id="f.id" :model-value="{ from: state.filters.amount_from, to: state.filters.amount_to }" label="Amount" prefix="Rs" @update:model-value="(range: NumberRangeValue) => set({ amount_from: range.from, amount_to: range.to })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-date="{ row }"><span class="whitespace-nowrap">{{ formatDate(row.date) }}</span></template>
      <template #cell-description="{ row }">
        <span class="block truncate font-medium">{{ row.description || '–' }}</span>
        <span class="block text-xs text-muted-foreground md:hidden">{{ row.type }}</span>
      </template>
      <template #cell-amount="{ row }"><span class="tabular-nums">{{ formatMoney(row.amount) }}</span></template>
      <template #cell-actions="{ row }">
        <Button v-if="auth.can('expense.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${row.description || 'expense'}`" @click="openForm(row)"><Pencil aria-hidden="true" /></Button>
      </template>
    </DataTable>

    <ExpenseFormDialog v-model:open="formOpen" :expense="editing" @saved="onSaved" />
  </div>
</template>
