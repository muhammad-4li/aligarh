<script setup lang="ts">
import { FileSpreadsheet, Pencil, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Badge, Button, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { ALL, anyOption, filterSetter, tagList, textOptions, textTag } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { itemCategories, itemLocations, listItems } from '../api'
import ItemFormDialog from '../components/ItemFormDialog.vue'
import type { StockItem } from '../types'

/** Things the school keeps in stock, with what is running low. */
const auth = useAuthStore()
const table = useTable(listItems, { defaultSort: 'name' })
const { state } = table

const categoryOptions = computed(() => textOptions('All categories', itemCategories.value))
const locationOptions = computed(() => textOptions('Anywhere', itemLocations.value))
const stockOptions = [anyOption('Any stock'), { value: 'low', label: 'Running low' }, { value: 'out', label: 'Out of stock' }]
const tags = computed(() => {
  const on = state.filters
  return tagList(
    textTag('location', on.location, 'Kept in'),
  )
})
const set = filterSetter(state)

const formOpen = ref(false)
const editing = ref<StockItem | null>(null)
function openForm(item: StockItem | null): void {
  editing.value = item
  formOpen.value = true
}

const columns: Column[] = [
  { key: 'name', label: 'Item', sort: true, primary: true },
  { key: 'category', label: 'Category', class: 'hidden md:table-cell' },
  { key: 'location', label: 'Kept in', class: 'hidden lg:table-cell' },
  { key: 'qty', label: 'In stock', sort: true, align: 'right' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<StockItem & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader title="Items" :description="total === undefined ? undefined : `${total.toLocaleString()} ${total === 1 ? 'item' : 'items'}`">
      <template #actions>
        <Button v-if="auth.can('items.add')" as-child variant="outline"><RouterLink :to="{ name: 'import-items' }"><FileSpreadsheet aria-hidden="true" />Import</RouterLink></Button>
        <Button v-if="auth.can('items.add')" @click="openForm(null)"><Plus aria-hidden="true" />Add an item</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Stock items"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No items yet"
      empty-description="Add the things you keep in stock; purchase vouchers then add to their quantity."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Item, category or place"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.category ?? ALL" :options="categoryOptions" class="w-40" aria-label="Category" @update:model-value="(value) => set({ category: value })" />
          <Select :model-value="state.filters.stock ?? ALL" :options="stockOptions" class="w-36" aria-label="Stock" @update:model-value="(value) => set({ stock: value })" />

          <template #more>
            <FormField v-slot="f" label="Kept in">
              <Select v-bind="f" :model-value="state.filters.location ?? ALL" :options="locationOptions" @update:model-value="(value) => set({ location: value })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-name="{ row }">
        <span class="block truncate font-medium">{{ row.name }}</span>
        <span class="block truncate text-xs text-muted-foreground md:hidden">{{ row.category }}</span>
      </template>
      <template #cell-location="{ row }">{{ row.location || '–' }}</template>
      <template #cell-qty="{ row }">
        <span class="inline-flex items-center gap-2">
          <Badge v-if="row.low" tone="warning">Low</Badge>
          <span class="tabular-nums">{{ row.qty ?? 0 }}</span>
        </span>
        <span v-if="row.reorder_level !== null" class="block text-xs text-muted-foreground">Reorder at {{ row.reorder_level }}</span>
      </template>
      <template #cell-actions="{ row }">
        <Button v-if="auth.can('items.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${row.name}`" @click="openForm(row)"><Pencil aria-hidden="true" /></Button>
      </template>
    </DataTable>

    <ItemFormDialog v-model:open="formOpen" :item="editing" :categories="itemCategories" @saved="table.load" />
  </div>
</template>
