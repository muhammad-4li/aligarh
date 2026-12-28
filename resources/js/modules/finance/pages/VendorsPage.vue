<script setup lang="ts">
import { Pencil, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, ChoiceGroup } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { ALL, anyOption, choiceTag, filterSetter, tagList } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { listVendors } from '../api'
import VendorFormDialog from '../components/VendorFormDialog.vue'
import type { Vendor } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

/** Suppliers the school buys from. */
const auth = useAuthStore()
const table = useTable(listVendors, { defaultSort: 'name' })
const { state } = table
const set = filterSetter(state)

const voucherOptions = [anyOption(), { value: '1', label: 'With vouchers' }, { value: '0', label: 'None yet' }]
const missingOptions = [anyOption(), { value: 'phone', label: 'No phone' }]
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('vouchers', on.vouchers, [voucherOptions[1]!, { value: '0', label: 'No vouchers yet' }]),
    choiceTag('missing', on.missing, missingOptions),
  )
})

const formOpen = ref(false)
const editing = ref<Vendor | null>(null)
function openForm(vendor: Vendor | null): void {
  editing.value = vendor
  formOpen.value = true
}

const columns: Column[] = [
  { key: 'name', label: 'Vendor', sort: true, primary: true },
  { key: 'phone', label: 'Phone', class: 'hidden md:table-cell' },
  { key: 'email', label: 'Email', class: 'hidden lg:table-cell' },
  { key: 'vouchers', label: 'Vouchers', align: 'right' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Vendor & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader title="Vendors" :description="total === undefined ? undefined : `${total.toLocaleString()} ${total === 1 ? 'vendor' : 'vendors'}`">
      <template #actions>
        <Button v-if="auth.can('vendors.add')" @click="openForm(null)"><Plus aria-hidden="true" />Add a vendor</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Vendors"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No vendors yet"
      empty-description="Add the shops and suppliers you buy from, then record what you buy on a voucher."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Vendor, contact person, phone or email"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <template #more>
            <FormField v-slot="f" label="Vouchers">
              <ChoiceGroup v-bind="f" :model-value="state.filters.vouchers ?? ALL" :options="voucherOptions" aria-label="Vouchers" @update:model-value="(value) => set({ vouchers: value })" />
            </FormField>
            <FormField v-slot="f" label="Missing details">
              <ChoiceGroup v-bind="f" :model-value="state.filters.missing ?? ALL" :options="missingOptions" aria-label="Missing details" @update:model-value="(value) => set({ missing: value })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-name="{ row }">
        <span class="block truncate font-medium">{{ row.name }}</span>
        <span class="block truncate text-xs text-muted-foreground">{{ row.contact_person }}</span>
      </template>
      <template #cell-phone="{ row }">
        <a v-if="row.phone" :href="`tel:${cleanPhone(row.phone)}`" class="tabular-nums hover:underline">{{ formatPhone(row.phone) }}</a><span v-else>–</span>
      </template>
      <template #cell-email="{ row }">
        <a v-if="row.email" :href="`mailto:${row.email}`" class="hover:underline">{{ row.email }}</a><span v-else>–</span>
      </template>
      <template #cell-vouchers="{ row }">
        <RouterLink v-if="row.vouchers && auth.can('vouchers.index')" :to="{ name: 'vouchers', query: { 'filter.vendor_id': row.id } }" class="tabular-nums hover:underline">{{ row.vouchers }}</RouterLink>
        <span v-else class="tabular-nums">{{ row.vouchers }}</span>
      </template>
      <template #cell-actions="{ row }">
        <Button v-if="auth.can('vendors.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${row.name}`" @click="openForm(row)"><Pencil aria-hidden="true" /></Button>
      </template>
    </DataTable>

    <VendorFormDialog v-model:open="formOpen" :vendor="editing" @saved="table.load" />
  </div>
</template>
