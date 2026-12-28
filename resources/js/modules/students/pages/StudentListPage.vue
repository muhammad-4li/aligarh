<script setup lang="ts">
import { GraduationCap, LayoutGrid, Plus, Rows3 } from '@lucide/vue'
import { useLocalStorage } from '@vueuse/core'
import { computed } from 'vue'
import DataTable from '@/components/app/DataTable.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import TablePagination from '@/components/app/TablePagination.vue'
import type { Column } from '@/components/app/types'
import { Badge, Button, Card, ChoiceGroup, Select, Skeleton, Tooltip } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatDate } from '@/lib/dates'
import { useClassOptions } from '@/lib/lookups/classes'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { classic, listStudents } from '../api'
import FeeStatusBadge from '../components/FeeStatusBadge.vue'
import StudentActions from '../components/StudentActions.vue'
import StudentAvatar from '../components/StudentAvatar.vue'
import StudentCard from '../components/StudentCard.vue'
import type { StudentListItem } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const auth = useAuthStore()
const { classes } = useClassOptions()

const table = useTable(listStudents, { defaultSort: 'name', filters: { active: '1' } })
const { state } = table

/** Cards with photos, as the classic grid; needs the same permission as before. */
const canUseCards = computed(() => auth.can('students.grid'))
const layout = useLocalStorage<'table' | 'cards'>('aligarh-students-layout', 'table')
const showCards = computed(() => canUseCards.value && layout.value === 'cards')

// Select items cannot use an empty value, so "all" stands for "no filter".
const ALL = 'all'
const classOptions = computed(() => [{ value: ALL, label: 'All classes' }, ...classes.value.map((c) => ({ value: String(c.id), label: c.name }))])
const sectionOptions = computed(() => {
  const selected = classes.value.find((c) => String(c.id) === state.filters.class_id)
  return [{ value: ALL, label: 'All sections' }, ...(selected?.sections ?? []).map((s) => ({ value: String(s.id), label: s.name }))]
})
const statusOptions = [
  { value: '1', label: 'Studying' },
  { value: '0', label: 'Left the school' },
  { value: '0,1', label: 'Everyone' },
]
const genderOptions = [
  { value: ALL, label: 'Any gender' },
  { value: 'Male', label: 'Boys' },
  { value: 'Female', label: 'Girls' },
]

function setClass(value: string | undefined): void {
  state.filters = { ...state.filters, class_id: value === ALL ? undefined : value, section_id: undefined }
}

function setFilter(key: string, value: string | undefined): void {
  state.filters = { ...state.filters, [key]: value === ALL ? undefined : value }
}

const showFees = computed(() => auth.can('fee.index'))
const columns = computed<Column[]>(() => [
  { key: 'name', label: 'Student', sort: true, primary: true },
  { key: 'class', label: 'Class', sort: 'class' },
  { key: 'father_name', label: 'Father', class: 'hidden lg:table-cell' },
  { key: 'phone', label: 'Contact', class: 'hidden xl:table-cell' },
  { key: 'date_of_admission', label: 'Admitted', sort: true, class: 'hidden xl:table-cell' },
  ...(showFees.value ? [{ key: 'fee', label: 'Fee', align: 'right' as const }] : []),
  { key: 'actions', label: 'Actions', align: 'right' },
])

const rows = computed(() => table.rows.value as unknown as Array<StudentListItem & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader title="Students" :description="total !== undefined ? `${total.toLocaleString()} ${state.filters.active === '1' ? 'studying' : 'shown'} in session ${auth.academicSession?.title ?? ''}` : undefined">
      <template #actions>
        <div v-if="canUseCards" class="flex rounded-md border bg-card p-0.5" role="group" aria-label="Layout">
          <Tooltip text="Table">
            <Button variant="ghost" size="icon-sm" :aria-pressed="layout === 'table'" :class="layout === 'table' && 'bg-muted'" aria-label="Show as a table" @click="layout = 'table'"><Rows3 aria-hidden="true" /></Button>
          </Tooltip>
          <Tooltip text="Cards with photos">
            <Button variant="ghost" size="icon-sm" :aria-pressed="layout === 'cards'" :class="layout === 'cards' && 'bg-muted'" aria-label="Show as cards" @click="layout = 'cards'"><LayoutGrid aria-hidden="true" /></Button>
          </Tooltip>
        </div>
        <Button v-if="auth.can('students.add')" as-child><RouterLink :to="{ name: 'student-new' }"><Plus aria-hidden="true" />Admit a student</RouterLink></Button>
      </template>
    </PageHeader>

    <template v-if="!showCards">
      <DataTable
        v-model:page="state.page"
        v-model:per-page="state.perPage"
        caption="Students"
        row-key="id"
        :columns="columns"
        :rows="rows"
        :meta="table.meta.value"
        :loading="table.loading.value"
        :error="table.error.value"
        :sort-direction="table.sortDirection"
        :filtered="table.hasFilters.value"
        empty-title="No students in this session yet"
        empty-description="Admitted students appear here."
        @sort="table.toggleSort"
        @retry="table.load"
        @clear-filters="table.clearFilters"
      >
        <template #toolbar>
          <FilterBar v-model:search="state.search" placeholder="Name, father, GR no. or phone" :active="table.hasFilters.value" @clear="table.clearFilters">
            <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="setClass" />
            <Select v-if="state.filters.class_id" :model-value="state.filters.section_id ?? ALL" :options="sectionOptions" class="w-36" aria-label="Section" @update:model-value="(v) => setFilter('section_id', v)" />
            <ChoiceGroup :block="false" :model-value="state.filters.gender ?? ALL" :options="genderOptions" aria-label="Gender" @update:model-value="(v) => setFilter('gender', v)" />
            <ChoiceGroup :block="false" v-model="state.filters.active" :options="statusOptions" aria-label="Status" />
          </FilterBar>
        </template>

        <template #cell-name="{ row }">
          <div class="flex items-center gap-3">
            <StudentAvatar :name="row.name" :photo-url="row.photo_url" />
            <div class="min-w-0">
              <RouterLink v-if="auth.can('students.profile')" :to="{ name: 'student', params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.name }}</RouterLink>
              <span v-else class="block truncate font-medium">{{ row.name }}</span>
              <span class="flex items-center gap-2 text-xs text-muted-foreground">
                {{ row.gr_no }}
                <Badge v-if="!row.active" tone="warning">Left</Badge>
              </span>
            </div>
          </div>
        </template>
        <template #cell-class="{ row }">{{ row.class?.name ?? '–' }}<span v-if="row.section" class="text-muted-foreground"> · {{ row.section.name }}</span></template>
        <template #cell-father_name="{ row }">{{ row.father_name || '–' }}</template>
        <template #cell-phone="{ row }">
          <a v-if="row.phone" :href="`tel:${cleanPhone(row.phone)}`" class="tabular-nums hover:underline">{{ formatPhone(row.phone) }}</a>
          <span v-else>–</span>
        </template>
        <template #cell-date_of_admission="{ row }">{{ formatDate(row.date_of_admission) || '–' }}</template>
        <template #cell-fee="{ row }">
          <div class="flex items-center justify-end gap-2">
            <span class="tabular-nums text-muted-foreground">{{ formatMoney(row.monthly_fee) }}</span>
            <FeeStatusBadge v-if="row.fee_status" :status="row.fee_status" />
          </div>
        </template>
        <template #cell-actions="{ row }"><StudentActions :student="row" /></template>
      </DataTable>
    </template>

    <!-- Cards -->
    <div v-else class="grid gap-4">
      <Card class="p-3">
        <FilterBar v-model:search="state.search" placeholder="Name, father, GR no. or phone" :active="table.hasFilters.value" @clear="table.clearFilters">
          <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="setClass" />
          <Select v-if="state.filters.class_id" :model-value="state.filters.section_id ?? ALL" :options="sectionOptions" class="w-36" aria-label="Section" @update:model-value="(v) => setFilter('section_id', v)" />
          <ChoiceGroup :block="false" v-model="state.filters.active" :options="statusOptions" aria-label="Status" />
        </FilterBar>
      </Card>
      <div v-if="table.loading.value && rows.length === 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Skeleton v-for="n in 6" :key="n" class="h-40 rounded-lg" />
      </div>
      <Card v-else-if="rows.length === 0">
        <EmptyState :icon="GraduationCap" :title="table.hasFilters.value ? 'Nothing matches these filters' : 'No students in this session yet'">
          <Button v-if="table.hasFilters.value" variant="outline" @click="table.clearFilters">Clear filters</Button>
        </EmptyState>
      </Card>
      <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" :class="table.loading.value && 'opacity-60'">
        <StudentCard v-for="student in rows" :key="student.id" :student="student" />
      </div>
      <Card v-if="table.meta.value && table.meta.value.total > 0">
        <TablePagination v-model:page="state.page" v-model:per-page="state.perPage" :meta="table.meta.value" />
      </Card>
    </div>
  </div>
</template>
