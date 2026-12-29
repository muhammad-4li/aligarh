<script setup lang="ts">
import { FileSpreadsheet, Pencil, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import NumberRangeInput, { type NumberRangeValue } from '@/components/app/NumberRangeInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatMoney } from '@/lib/money'
import { ALL, anyOption, filterSetter, numberTag, tagList, textOptions, textTag } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { bookAuthors, bookPublishers, listBooks, totalCopies } from '../api'
import BookFormDialog from '../components/BookFormDialog.vue'
import type { Book } from '../types'

/** The school library's books. */
const auth = useAuthStore()
const table = useTable(listBooks, { defaultSort: 'title' })
const { state } = table
const set = filterSetter(state)

const copyOptions = [anyOption('Any number of copies'), { value: '1', label: 'Copies in the library' }, { value: '0', label: 'No copies left' }]
const authorOptions = computed(() => textOptions('Any author', bookAuthors.value))
const publisherOptions = computed(() => textOptions('Any publisher', bookPublishers.value))
const tags = computed(() => {
  const on = state.filters
  return tagList(
    textTag('author', on.author, 'Author'),
    textTag('publisher', on.publisher, 'Publisher'),
    numberTag('Price', ['price_from', 'price_to'], on.price_from, on.price_to, formatMoney),
  )
})

const formOpen = ref(false)
const editing = ref<Book | null>(null)
function openForm(book: Book | null): void {
  editing.value = book
  formOpen.value = true
}

const columns: Column[] = [
  { key: 'title', label: 'Book', sort: true, primary: true },
  { key: 'publisher', label: 'Publisher', class: 'hidden lg:table-cell' },
  { key: 'qty', label: 'Copies', sort: true, align: 'right' },
  { key: 'rate', label: 'Price', align: 'right', class: 'hidden md:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Book & Record<string, unknown>>)
const description = computed(() => {
  const total = table.meta.value?.total
  if (total === undefined) return undefined
  return `${total.toLocaleString()} ${total === 1 ? 'book' : 'books'}${totalCopies.value !== null ? `, ${totalCopies.value.toLocaleString()} copies in all` : ''}`
})
</script>

<template>
  <div>
    <PageHeader title="Library" :description="description">
      <template #actions>
        <Button v-if="auth.can('library.add')" as-child variant="outline"><RouterLink :to="{ name: 'import-books' }"><FileSpreadsheet aria-hidden="true" />Import</RouterLink></Button>
        <Button v-if="auth.can('library.add')" @click="openForm(null)"><Plus aria-hidden="true" />Add a book</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Library books"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No books yet"
      empty-description="Add the library's books to keep track of how many copies there are."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Title, author or publisher"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.copies ?? ALL" :options="copyOptions" class="w-52" aria-label="Copies" @update:model-value="(value) => set({ copies: value })" />

          <template #more>
            <FormField v-slot="f" label="Author">
              <Select v-bind="f" :model-value="state.filters.author ?? ALL" :options="authorOptions" @update:model-value="(value) => set({ author: value })" />
            </FormField>
            <FormField v-slot="f" label="Publisher">
              <Select v-bind="f" :model-value="state.filters.publisher ?? ALL" :options="publisherOptions" @update:model-value="(value) => set({ publisher: value })" />
            </FormField>
            <FormField v-slot="f" label="Price">
              <NumberRangeInput :id="f.id" :model-value="{ from: state.filters.price_from, to: state.filters.price_to }" label="Price" prefix="Rs" @update:model-value="(range: NumberRangeValue) => set({ price_from: range.from, price_to: range.to })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-title="{ row }">
        <span class="block truncate font-medium">{{ row.title }}</span>
        <span class="block truncate text-xs text-muted-foreground">{{ [row.author, row.edition && `${row.edition} edition`].filter(Boolean).join(' · ') || '–' }}</span>
      </template>
      <template #cell-publisher="{ row }">{{ row.publisher || '–' }}</template>
      <template #cell-qty="{ row }"><span class="tabular-nums">{{ row.qty ?? 0 }}</span></template>
      <template #cell-rate="{ row }"><span class="tabular-nums">{{ row.rate ? formatMoney(row.rate) : '–' }}</span></template>
      <template #cell-actions="{ row }">
        <Button v-if="auth.can('library.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${row.title}`" @click="openForm(row)"><Pencil aria-hidden="true" /></Button>
      </template>
    </DataTable>

    <BookFormDialog v-model:open="formOpen" :book="editing" @saved="table.load" />
  </div>
</template>
