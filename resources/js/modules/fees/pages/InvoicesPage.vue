<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { FilePlus2, Files, Printer } from '@lucide/vue'
import { Button, Select } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { useTable } from '@/composables/useTable'
import { dayjs, formatDate } from '@/lib/dates'
import { useClassOptions } from '@/lib/lookups/classes'
import { formatMoney } from '@/lib/money'
import { listInvoices, printLinks } from '../api'
import InvoiceStatusBadge from '../components/InvoiceStatusBadge.vue'
import type { FeeInvoiceSummary } from '../types'

/** Every fee invoice, newest first, with filters for what is unpaid or overdue. */
const auth = useAuthStore()
const { classes } = useClassOptions()
const table = useTable(listInvoices, { defaultSort: '-id' })
const { state } = table

const ALL = 'all'
const statusOptions = [
  { value: ALL, label: 'All invoices' },
  { value: 'unpaid', label: 'Not paid' },
  { value: 'overdue', label: 'Overdue' },
  { value: 'paid', label: 'Paid' },
]
const classOptions = computed(() => [{ value: ALL, label: 'All classes' }, ...classes.value.map((item) => ({ value: String(item.id), label: item.name }))])
function setFilter(key: string, value: string | undefined): void {
  state.filters = { ...state.filters, [key]: value === ALL ? undefined : value }
}
function setDates(range: DateRangeValue): void {
  state.filters = { ...state.filters, from: range.from ?? undefined, to: range.to ?? undefined }
}

const columns: Column[] = [
  { key: 'id', label: 'Invoice', sort: true, primary: true },
  { key: 'student', label: 'Student' },
  { key: 'months', label: 'Months', class: 'hidden lg:table-cell' },
  { key: 'due_date', label: 'Due', sort: true, class: 'hidden md:table-cell' },
  { key: 'net', label: 'Amount', align: 'right' },
  { key: 'status', label: 'Status' },
]
const rows = computed(() => table.rows.value as unknown as Array<FeeInvoiceSummary & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
function months(list: string[]): string {
  if (!list.length) return '–'
  const names = list.map((month) => dayjs(`${month}-01`).format('MMM YYYY'))
  return names.length > 2 ? `${names[0]} to ${names.at(-1)} (${names.length})` : names.join(', ')
}
</script>

<template>
  <div>
    <PageHeader title="Fees" :description="total === undefined ? undefined : `${total.toLocaleString()} ${total === 1 ? 'invoice' : 'invoices'}`">
      <template #actions>
        <Button v-if="state.filters.class_id && auth.can('fee.bulk.print.invoice')" as="a" :href="printLinks.classInvoices(state.filters.class_id, state.filters.status)" target="_blank" rel="noopener" variant="outline">
          <Printer aria-hidden="true" />Print {{ classes.find((item) => String(item.id) === state.filters.class_id)?.name ?? 'class' }}'s invoices
        </Button>
        <Button v-if="auth.can(['fee.bulk.create.invoice', 'fee.bulk.create.group.invoice'])" as-child variant="outline"><RouterLink :to="{ name: 'invoices-bulk' }"><Files aria-hidden="true" />Invoices for many</RouterLink></Button>
        <Button v-if="auth.can('fee.create')" as-child><RouterLink :to="{ name: 'invoice-new' }"><FilePlus2 aria-hidden="true" />New invoice</RouterLink></Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Fee invoices"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No invoices yet"
      empty-description="Invoices made for students show here."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar v-model:search="state.search" placeholder="Invoice number, student or GR number" :active="table.hasFilters.value" @clear="table.clearFilters">
          <Select :model-value="state.filters.status ?? ALL" :options="statusOptions" class="w-40" aria-label="Status" @update:model-value="(v) => setFilter('status', v)" />
          <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="(v) => setFilter('class_id', v)" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Issued" class="w-56" @update:model-value="setDates" />
        </FilterBar>
      </template>
      <template #cell-id="{ row }">
        <RouterLink :to="{ name: 'invoice', params: { id: row.id } }" class="font-medium tabular-nums hover:underline">#{{ row.id }}</RouterLink>
        <span class="block text-xs text-muted-foreground">{{ formatDate(row.issued_on) }}</span>
      </template>
      <template #cell-student="{ row }">
        <span class="block truncate font-medium">{{ row.student?.name ?? 'Removed student' }}</span>
        <span class="block truncate text-xs text-muted-foreground">{{ [row.student?.gr_no, row.student?.class?.name].filter(Boolean).join(' · ') }}</span>
      </template>
      <template #cell-months="{ row }">{{ months(row.months) }}</template>
      <template #cell-due_date="{ row }"><span class="whitespace-nowrap">{{ formatDate(row.due_date) }}</span></template>
      <template #cell-net="{ row }"><span class="tabular-nums">{{ formatMoney(row.net) }}</span></template>
      <template #cell-status="{ row }"><InvoiceStatusBadge :status="row.status" /></template>
    </DataTable>
  </div>
</template>
