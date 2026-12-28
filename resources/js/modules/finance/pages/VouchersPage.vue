<script setup lang="ts">
import { Plus } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import NumberRangeInput, { type NumberRangeValue } from '@/components/app/NumberRangeInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatDate } from '@/lib/dates'
import { formatMoney } from '@/lib/money'
import { ALL, choiceTag, filterSetter, idOptions, numberTag, tagList } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { allItems, allVendors, listVouchers } from '../api'
import type { StockItem, Vendor, VoucherSummary } from '../types'

/** Purchase vouchers: what was bought from whom. Saving one adds to the items' stock. */
const auth = useAuthStore()
const table = useTable(listVouchers, { defaultSort: '-date' })
const { state } = table

const vendors = ref<Vendor[]>([])
const items = ref<StockItem[]>([])
onMounted(() => {
  void allVendors().catch(() => []).then((list) => (vendors.value = list))
  if (auth.can('items.index')) void allItems().catch(() => []).then((list) => (items.value = list))
})
const vendorOptions = computed(() => idOptions('All vendors', vendors.value))
const itemOptions = computed(() => idOptions('Any item', items.value))
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('item_id', on.item_id, itemOptions.value, 'Item'),
    numberTag('Amount', ['amount_from', 'amount_to'], on.amount_from, on.amount_to, formatMoney),
  )
})
const set = filterSetter(state)

const canOpen = computed(() => auth.can(['vouchers.detail', 'vouchers.edit']))
const columns: Column[] = [
  { key: 'voucher_no', label: 'Voucher', primary: true },
  { key: 'vendor', label: 'Vendor' },
  { key: 'date', label: 'Date', sort: true, class: 'hidden md:table-cell' },
  { key: 'lines_count', label: 'Items', align: 'right', class: 'hidden lg:table-cell' },
  { key: 'amount', label: 'Amount', sort: true, align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<VoucherSummary & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader title="Vouchers" :description="total === undefined ? undefined : `${total.toLocaleString()} purchase ${total === 1 ? 'voucher' : 'vouchers'}`">
      <template #actions>
        <Button v-if="auth.can('vouchers.add')" as-child><RouterLink :to="{ name: 'voucher-new' }"><Plus aria-hidden="true" />New voucher</RouterLink></Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Purchase vouchers"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No vouchers yet"
      empty-description="Record what you buy from vendors; the items' stock goes up by itself."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Voucher number or vendor"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.vendor_id ?? ALL" :options="vendorOptions" class="w-44" aria-label="Vendor" @update:model-value="(value) => set({ vendor_id: value })" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Voucher dates" class="w-56" @update:model-value="(range: DateRangeValue) => set({ from: range.from, to: range.to })" />

          <template #more>
            <FormField v-if="items.length" v-slot="f" label="Item bought">
              <Select v-bind="f" :model-value="state.filters.item_id ?? ALL" :options="itemOptions" @update:model-value="(value) => set({ item_id: value })" />
            </FormField>
            <FormField v-slot="f" label="Amount">
              <NumberRangeInput :id="f.id" :model-value="{ from: state.filters.amount_from, to: state.filters.amount_to }" label="Amount" prefix="Rs" @update:model-value="(range: NumberRangeValue) => set({ amount_from: range.from, amount_to: range.to })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-voucher_no="{ row }">
        <RouterLink v-if="canOpen" :to="{ name: 'voucher', params: { id: row.id } }" class="font-medium hover:underline">{{ row.voucher_no }}</RouterLink>
        <span v-else class="font-medium">{{ row.voucher_no }}</span>
        <span class="block text-xs text-muted-foreground md:hidden">{{ formatDate(row.date) }}</span>
      </template>
      <template #cell-vendor="{ row }">{{ row.vendor?.name ?? '–' }}</template>
      <template #cell-date="{ row }"><span class="whitespace-nowrap">{{ formatDate(row.date) }}</span></template>
      <template #cell-lines_count="{ row }"><span class="tabular-nums">{{ row.lines_count }}</span></template>
      <template #cell-amount="{ row }"><span class="tabular-nums">{{ formatMoney(row.amount) }}</span></template>
    </DataTable>
  </div>
</template>
