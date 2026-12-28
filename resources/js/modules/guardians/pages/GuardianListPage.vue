<script setup lang="ts">
import { EllipsisVertical, Pencil, UserPlus, UserRound } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Avatar, Badge, Button, DropdownMenu, DropdownMenuItem, Select } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import type { GuardianOption } from '@/lib/lookups/guardians'
import { useAuthStore } from '@/stores/auth'
import { listGuardians } from '../api'
import GuardianFormDialog from '../components/GuardianFormDialog.vue'
import type { GuardianListItem } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const auth = useAuthStore()
const router = useRouter()
const table = useTable(listGuardians, { defaultSort: 'name' })
const { state } = table
const addOpen = ref(false)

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
  { key: 'phone', label: 'Phone' },
  { key: 'email', label: 'Email', class: 'hidden lg:table-cell' },
  { key: 'children', label: 'Children', sort: 'children' },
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
        <Button v-if="auth.can('guardian.add')" @click="addOpen = true"><UserPlus aria-hidden="true" />Add a guardian</Button>
      </template>
    </PageHeader>

    <DataTable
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
        <a v-if="row.phone" :href="`tel:${cleanPhone(row.phone)}`" class="tabular-nums hover:underline">{{ formatPhone(row.phone) }}</a>
        <span v-else>–</span>
      </template>
      <template #cell-email="{ row }">
        <a v-if="row.email" :href="`mailto:${row.email}`" class="hover:underline">{{ row.email }}</a>
        <span v-else>–</span>
      </template>
      <template #cell-children="{ row }">
        <Badge v-if="row.children_studying" tone="success">{{ row.children_studying }} studying</Badge>
        <span v-else class="text-sm text-muted-foreground">{{ row.children ? 'None studying now' : 'No children yet' }}</span>
      </template>
      <template #cell-actions="{ row }">
        <DropdownMenu>
          <template #trigger>
            <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${row.name}`"><EllipsisVertical aria-hidden="true" /></Button>
          </template>
          <DropdownMenuItem v-if="auth.can('guardian.profile')" as-child>
            <RouterLink :to="{ name: 'guardian', params: { id: row.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
          </DropdownMenuItem>
          <DropdownMenuItem v-if="auth.can('guardian.profile') && auth.can('guardian.edit')" as-child>
            <RouterLink :to="{ name: 'guardian', params: { id: row.id }, query: { edit: '1' } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
          </DropdownMenuItem>
        </DropdownMenu>
      </template>
    </DataTable>

    <GuardianFormDialog v-model:open="addOpen" @added="onAdded" />
  </div>
</template>
