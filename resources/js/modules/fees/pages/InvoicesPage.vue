<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import MonthInput from '@/components/app/MonthInput.vue'
import NumberRangeInput, { type NumberRangeValue } from '@/components/app/NumberRangeInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Banknote, Table2, FilePlus2, Files, Printer } from '@lucide/vue'
import { Button, ChoiceGroup, Select } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { useTable } from '@/composables/useTable'
import { dayjs, formatDate } from '@/lib/dates'
import { ALL, anyOption, choiceTag, dateTag, filterSetter, idOptions, numberTag, tagList } from '@/lib/filters'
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

const statusOptions = [
  anyOption('All invoices'),
  { value: 'unpaid', label: 'Not paid' },
  { value: 'overdue', label: 'Overdue' },
  { value: 'partly_paid', label: 'Part paid' },
  { value: 'paid', label: 'Paid in full' },
]
const classOptions = computed(() => idOptions('All classes', classes.value))
const sectionOptions = computed(() => {
  const selected = classes.value.find((item) => String(item.id) === state.filters.class_id)
  return idOptions('All sections', selected?.sections ?? [])
})
const methodOptions = [anyOption(), { value: 'Cash', label: 'Cash' }, { value: 'Chalan', label: 'Bank' }]
const arrearsOptions = [anyOption(), { value: '1', label: 'With arrears' }, { value: '0', label: 'Without' }]

const set = filterSetter(state)
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('section_id', on.section_id, sectionOptions.value, 'Section'),
    !!on.month && { keys: ['month'], label: `Fee of ${formatDate(`${on.month}-01`, 'MMMM YYYY')}` },
    dateTag('Due', ['due_from', 'due_to'], on.due_from, on.due_to),
    dateTag('Paid', ['paid_from', 'paid_to'], on.paid_from, on.paid_to),
    choiceTag('method', on.method, methodOptions, 'Paid by'),
    numberTag('Amount', ['amount_from', 'amount_to'], on.amount_from, on.amount_to, formatMoney),
    choiceTag('arrears', on.arrears, [arrearsOptions[1]!, { value: '0', label: 'Without arrears' }]),
  )
})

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
        <Button v-if="state.filters.class_id && total && auth.can('fee.bulk.print.invoice')" as="a" :href="printLinks.classInvoices(state.filters.class_id, state.filters)" target="_blank" rel="noopener" variant="outline">
          <Printer aria-hidden="true" />Print {{ classes.find((item) => String(item.id) === state.filters.class_id)?.name ?? 'class' }}'s invoices
        </Button>
        <Button v-if="auth.can('fee.collect.store')" as-child variant="outline"><RouterLink :to="{ name: 'fees-collect' }"><Banknote aria-hidden="true" />Collect fees</RouterLink></Button>
        <Button v-if="auth.can('fee.update')" as-child variant="outline"><RouterLink :to="{ name: 'class-fees', query: { class: state.filters.class_id } }"><Table2 aria-hidden="true" />Class fees</RouterLink></Button>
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
        <FilterBar
          v-model:search="state.search"
          placeholder="Invoice number, student or GR number"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.status ?? ALL" :options="statusOptions" class="w-40" aria-label="Status" @update:model-value="(value) => set({ status: value })" />
          <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="(value) => set({ class_id: value, section_id: undefined })" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Issued" class="w-56" @update:model-value="(range: DateRangeValue) => set({ from: range.from, to: range.to })" />

          <template #more>
            <FormField v-slot="f" label="Section" :hint="state.filters.class_id ? undefined : 'Choose a class first.'">
              <Select v-bind="f" :model-value="state.filters.section_id ?? ALL" :options="sectionOptions" :disabled="!state.filters.class_id" @update:model-value="(value) => set({ section_id: value })" />
            </FormField>
            <FormField v-slot="f" label="Fee month">
              <MonthInput v-bind="f" :model-value="state.filters.month" clearable placeholder="Any month" @update:model-value="(value) => set({ month: value })" />
            </FormField>
            <FormField v-slot="f" label="Due date">
              <DateRangeInput :id="f.id" :model-value="{ from: state.filters.due_from, to: state.filters.due_to }" label="Due date" @update:model-value="(range: DateRangeValue) => set({ due_from: range.from, due_to: range.to })" />
            </FormField>
            <FormField v-slot="f" label="Paid on">
              <DateRangeInput :id="f.id" :model-value="{ from: state.filters.paid_from, to: state.filters.paid_to }" label="Paid on" @update:model-value="(range: DateRangeValue) => set({ paid_from: range.from, paid_to: range.to })" />
            </FormField>
            <FormField v-slot="f" label="Paid by">
              <ChoiceGroup v-bind="f" :model-value="state.filters.method ?? ALL" :options="methodOptions" aria-label="Paid by" @update:model-value="(value) => set({ method: value })" />
            </FormField>
            <FormField v-slot="f" label="Amount">
              <NumberRangeInput :id="f.id" :model-value="{ from: state.filters.amount_from, to: state.filters.amount_to }" label="Amount" prefix="Rs" @update:model-value="(range: NumberRangeValue) => set({ amount_from: range.from, amount_to: range.to })" />
            </FormField>
            <FormField v-slot="f" label="Arrears from before">
              <ChoiceGroup v-bind="f" :model-value="state.filters.arrears ?? ALL" :options="arrearsOptions" aria-label="Arrears from before" @update:model-value="(value) => set({ arrears: value })" />
            </FormField>
          </template>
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
