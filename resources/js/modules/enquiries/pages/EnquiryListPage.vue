<script setup lang="ts">
import { Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Badge, Button, ChoiceGroup, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatDate } from '@/lib/dates'
import { useClassOptions } from '@/lib/lookups/classes'
import { ALL, anyOption, choiceTag, filterSetter, idOptions, tagList, textOptions, textTag } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { listEnquiries, previousSchools } from '../api'
import EnquiryActions from '../components/EnquiryActions.vue'
import EnquiryFormDialog from '../components/EnquiryFormDialog.vue'
import { useDeleteEnquiry } from '../composables'
import type { Enquiry } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const auth = useAuthStore()
const { classes } = useClassOptions()
const table = useTable(listEnquiries, { defaultSort: '-date_of_visiting', filters: { status: 'waiting' } })
const { state } = table
const removeEnquiry = useDeleteEnquiry()

const formOpen = ref(false)
const editing = ref<Enquiry | null>(null)
function openAdd(): void {
  editing.value = null
  formOpen.value = true
}
function openEdit(enquiry: Enquiry): void {
  editing.value = enquiry
  formOpen.value = true
}
async function onDelete(enquiry: Enquiry): Promise<void> {
  if (await removeEnquiry(enquiry)) table.load()
}

const statusOptions = [
  { value: 'waiting', label: 'Not admitted yet' },
  { value: 'admitted', label: 'Admitted' },
  anyOption('All enquiries'),
]
const classOptions = computed(() => idOptions('All classes', classes.value))
const genderOptions = [anyOption(), { value: 'Male', label: 'Boys' }, { value: 'Female', label: 'Girls' }]
const schoolOptions = computed(() => textOptions('Any school', previousSchools.value))
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('gender', on.gender, genderOptions),
    textTag('last_school', on.last_school, 'From'),
  )
})
const set = filterSetter(state)

const columns: Column[] = [
  { key: 'name', label: 'Child', sort: true, primary: true },
  { key: 'class', label: 'Class wanted' },
  { key: 'phone', label: 'Phone', class: 'hidden md:table-cell' },
  { key: 'date_of_visiting', label: 'Visited', sort: true, class: 'hidden lg:table-cell' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Enquiry & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
const description = computed(() => {
  if (total.value === undefined) return undefined
  const what = state.filters.status === 'waiting' ? 'not admitted yet' : state.filters.status === 'admitted' ? 'admitted' : 'in all'
  return `${total.value.toLocaleString()} ${total.value === 1 ? 'enquiry' : 'enquiries'} ${what}`
})
</script>

<template>
  <div>
    <PageHeader title="Admission enquiries" :description="description">
      <template #actions>
        <Button v-if="auth.can('visitors.create')" @click="openAdd"><Plus aria-hidden="true" />Record an enquiry</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Admission enquiries"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No enquiries waiting"
      empty-description="When a family asks about admission, record it here so you can follow up and admit the child later."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Child, father, phone or previous school"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <ChoiceGroup :block="false" :model-value="state.filters.status ?? ALL" :options="statusOptions" aria-label="Status" @update:model-value="(value) => set({ status: value })" />
          <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="(value) => set({ class_id: value })" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Visited" class="w-56" @update:model-value="(range: DateRangeValue) => set({ from: range.from, to: range.to })" />

          <template #more>
            <FormField v-slot="f" label="Gender">
              <ChoiceGroup v-bind="f" :model-value="state.filters.gender ?? ALL" :options="genderOptions" aria-label="Gender" @update:model-value="(value) => set({ gender: value })" />
            </FormField>
            <FormField v-slot="f" label="Previous school">
              <Select v-bind="f" :model-value="state.filters.last_school ?? ALL" :options="schoolOptions" @update:model-value="(value) => set({ last_school: value })" />
            </FormField>
          </template>
        </FilterBar>
      </template>

      <template #cell-name="{ row }">
        <RouterLink v-if="auth.can('visitors.profile')" :to="{ name: 'enquiry', params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.name }}</RouterLink>
        <span v-else class="block truncate font-medium">{{ row.name }}</span>
        <span class="block truncate text-xs text-muted-foreground">Father: {{ row.father_name }}</span>
      </template>
      <template #cell-class="{ row }">{{ row.class?.name ?? '–' }}</template>
      <template #cell-phone="{ row }">
        <a v-if="row.phone" :href="`tel:${cleanPhone(row.phone)}`" class="tabular-nums hover:underline">{{ formatPhone(row.phone) }}</a>
        <span v-else>–</span>
      </template>
      <template #cell-date_of_visiting="{ row }">{{ formatDate(row.date_of_visiting) || '–' }}</template>
      <template #cell-status="{ row }">
        <Badge v-if="row.student" tone="success">Admitted</Badge>
        <Badge v-else tone="neutral">Not admitted</Badge>
      </template>
      <template #cell-actions="{ row }">
        <EnquiryActions :enquiry="row" @edit="openEdit(row)" @delete="onDelete(row)" />
      </template>
    </DataTable>

    <EnquiryFormDialog v-model:open="formOpen" :enquiry="editing" @saved="table.load" />
  </div>
</template>
