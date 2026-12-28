<script setup lang="ts">
import { UserPlus, Users } from '@lucide/vue'
import { useLocalStorage } from '@vueuse/core'
import { computed, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import ContactActions from '@/components/app/ContactActions.vue'
import DataTable from '@/components/app/DataTable.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import TablePagination from '@/components/app/TablePagination.vue'
import type { Column } from '@/components/app/types'
import ViewToggle from '@/components/app/ViewToggle.vue'
import { Avatar, Badge, Button, Card, Select, Skeleton } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import type { GuardianOption } from '@/lib/lookups/guardians'
import { useAuthStore } from '@/stores/auth'
import { listGuardians } from '../api'
import GuardianActions from '../components/GuardianActions.vue'
import GuardianCard from '../components/GuardianCard.vue'
import GuardianFormDialog from '../components/GuardianFormDialog.vue'
import type { GuardianListItem } from '../types'
import { formatPhone } from '@/lib/contact'

const auth = useAuthStore()
const router = useRouter()
const table = useTable(listGuardians, { defaultSort: 'name' })
const { state } = table
const addOpen = ref(false)
const layout = useLocalStorage<'table' | 'cards'>('aligarh-guardians-layout', 'table')

const ALL = 'all'
const studyingOptions = [
  { value: ALL, label: 'All guardians' },
  { value: '1', label: 'With a child studying' },
  { value: '0', label: 'No child studying now' },
]
function setStudying(value: string | undefined): void {
  state.filters = { ...state.filters, studying: value === ALL ? undefined : value }
}

const columns: Column[] = [
  { key: 'name', label: 'Guardian', sort: true, primary: true },
  { key: 'phone', label: 'Contact' },
  { key: 'children', label: 'Children studying', sort: 'children' },
  { key: 'address', label: 'Address', class: 'hidden xl:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
]

const rows = computed(() => table.rows.value as unknown as Array<GuardianListItem & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)

function onAdded(guardian: GuardianOption): void {
  if (auth.can('guardian.profile')) router.push({ name: 'guardian', params: { id: guardian.id } })
  else table.load()
}
</script>

<template>
  <div>
    <PageHeader title="Guardians" :description="total !== undefined ? `${total.toLocaleString()} parents and relatives who look after students` : undefined">
      <template #actions>
        <ViewToggle v-model="layout" cards-label="Cards with children" />
        <Button v-if="auth.can('guardian.add')" @click="addOpen = true"><UserPlus aria-hidden="true" />Add a guardian</Button>
      </template>
    </PageHeader>

    <DataTable
      v-if="layout === 'table'"
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Guardians"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No guardians yet"
      empty-description="Guardians are added when students are admitted."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar v-model:search="state.search" placeholder="Name, phone, email or occupation" :active="table.hasFilters.value" @clear="table.clearFilters">
          <Select :model-value="state.filters.studying ?? ALL" :options="studyingOptions" class="w-52" aria-label="Children" @update:model-value="setStudying" />
        </FilterBar>
      </template>

      <template #cell-name="{ row }">
        <div class="flex items-center gap-3">
          <Avatar :name="row.name" />
          <div class="min-w-0">
            <RouterLink v-if="auth.can('guardian.profile')" :to="{ name: 'guardian', params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.name }}</RouterLink>
            <span v-else class="block truncate font-medium">{{ row.name }}</span>
            <span v-if="row.profession" class="block truncate text-xs text-muted-foreground">{{ row.profession }}</span>
          </div>
        </div>
      </template>
      <template #cell-phone="{ row }">
        <span v-if="row.phone" class="block tabular-nums">{{ formatPhone(row.phone) }}</span>
        <span v-if="row.email" class="block max-w-56 truncate text-xs text-muted-foreground">{{ row.email }}</span>
        <span v-if="!row.phone && !row.email">–</span>
      </template>
      <template #cell-children="{ row }">
        <div v-if="row.studying?.length" class="flex max-w-xs flex-wrap gap-1">
          <component
            :is="auth.can('students.profile') ? RouterLink : 'span'"
            v-for="child in row.studying.slice(0, 3)"
            :key="child.id"
            :to="auth.can('students.profile') ? { name: 'student', params: { id: child.id } } : undefined"
            class="inline-flex items-center gap-1 rounded-full border bg-muted/50 px-2 py-0.5 text-xs hover:border-primary"
          >
            {{ child.name.split(' ')[0] }}<span v-if="child.class" class="text-muted-foreground">· {{ child.class }}</span>
          </component>
          <Badge v-if="row.studying.length > 3" tone="neutral">+{{ row.studying.length - 3 }}</Badge>
        </div>
        <Badge v-else-if="row.children_studying" tone="success">{{ row.children_studying }} studying</Badge>
        <span v-else class="text-sm text-muted-foreground">{{ row.children ? 'None studying now' : 'No children yet' }}</span>
      </template>
      <template #cell-address="{ row }"><span class="line-clamp-2 max-w-64 text-sm text-muted-foreground">{{ row.address || '–' }}</span></template>
      <template #cell-actions="{ row }">
        <div class="flex items-center justify-end gap-1">
          <span class="hidden md:block"><ContactActions :name="row.name" :phone="row.phone" :email="row.email" /></span>
          <GuardianActions :guardian="row" />
        </div>
      </template>
    </DataTable>

    <!-- Cards -->
    <div v-else class="grid gap-4">
      <Card class="p-3">
        <FilterBar v-model:search="state.search" placeholder="Name, phone, email or occupation" :active="table.hasFilters.value" @clear="table.clearFilters">
          <Select :model-value="state.filters.studying ?? ALL" :options="studyingOptions" class="w-52" aria-label="Children" @update:model-value="setStudying" />
        </FilterBar>
      </Card>
      <div v-if="table.loading.value && rows.length === 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Skeleton v-for="n in 6" :key="n" class="h-56 rounded-lg" />
      </div>
      <Card v-else-if="rows.length === 0">
        <EmptyState :icon="Users" :title="table.hasFilters.value ? 'Nothing matches these filters' : 'No guardians yet'">
          <Button v-if="table.hasFilters.value" variant="outline" @click="table.clearFilters">Clear filters</Button>
        </EmptyState>
      </Card>
      <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" :class="table.loading.value && 'opacity-60'">
        <GuardianCard v-for="guardian in rows" :key="guardian.id" :guardian="guardian" />
      </div>
      <Card v-if="table.meta.value && table.meta.value.total > 0">
        <TablePagination v-model:page="state.page" v-model:per-page="state.perPage" :meta="table.meta.value" />
      </Card>
    </div>

    <GuardianFormDialog v-model:open="addOpen" @added="onAdded" />
  </div>
</template>
