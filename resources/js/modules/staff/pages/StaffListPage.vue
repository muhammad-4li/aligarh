<script setup lang="ts">
import { EllipsisVertical, KeyRound, Pencil, Plus, UserRound } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, DropdownMenu, DropdownMenuItem, Tooltip } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatDate } from '@/lib/dates'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { listStaff } from '../api'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const props = defineProps<{ kind: StaffKind }>()
const config = computed(() => staffKinds[props.kind])
const p = computed(() => config.value.permission)
const auth = useAuthStore()
const table = useTable((params) => listStaff(config.value, params), { defaultSort: 'name' })
const { state } = table

const columns = computed<Column[]>(() => [
  { key: 'name', label: config.value.kind === 'teacher' ? 'Teacher' : 'Employee', sort: true, primary: true },
  { key: 'job', label: config.value.jobLabel },
  { key: 'phone', label: 'Phone', class: 'hidden md:table-cell' },
  { key: 'date_of_joining', label: 'Joined', sort: true, class: 'hidden lg:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
])
const rows = computed(() => table.rows.value as unknown as Array<StaffMember & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader :title="config.many" :description="total !== undefined ? `${total.toLocaleString()} ${total === 1 ? config.one : config.many.toLowerCase()}` : undefined">
      <template #actions>
        <Button v-if="auth.can(`${p}.add`)" as-child><RouterLink :to="{ name: `${kind}-new` }"><Plus aria-hidden="true" />Add a {{ config.one }}</RouterLink></Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      :caption="config.many"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      :empty-title="`No ${config.many.toLowerCase()} yet`"
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar v-model:search="state.search" :placeholder="kind === 'teacher' ? 'Name, phone, subject or ID card' : 'Name, phone, job or ID card'" :active="table.hasFilters.value" @clear="table.clearFilters" />
      </template>
      <template #cell-name="{ row }">
        <div class="flex items-center gap-3">
          <StudentAvatar :name="row.name" :photo-url="row.photo_url" />
          <div class="min-w-0">
            <RouterLink v-if="auth.can(`${p}.profile`)" :to="{ name: kind, params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.name }}</RouterLink>
            <span v-else class="block truncate font-medium">{{ row.name }}</span>
            <span class="flex items-center gap-1 text-xs text-muted-foreground">
              {{ row.email ?? '' }}
              <Tooltip v-if="row.has_login" text="Can sign in to the app"><KeyRound class="size-3.5" aria-label="Can sign in to the app" /></Tooltip>
            </span>
          </div>
        </div>
      </template>
      <template #cell-job="{ row }">{{ (kind === 'teacher' ? row.subject : row.role) || '–' }}</template>
      <template #cell-phone="{ row }">
        <a v-if="row.phone" :href="`tel:${cleanPhone(row.phone)}`" class="tabular-nums hover:underline">{{ formatPhone(row.phone) }}</a><span v-else>–</span>
      </template>
      <template #cell-date_of_joining="{ row }">{{ formatDate(row.date_of_joining) || '–' }}</template>
      <template #cell-actions="{ row }">
        <DropdownMenu>
          <template #trigger><Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${row.name}`"><EllipsisVertical aria-hidden="true" /></Button></template>
          <DropdownMenuItem v-if="auth.can(`${p}.profile`)" as-child>
            <RouterLink :to="{ name: kind, params: { id: row.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
          </DropdownMenuItem>
          <DropdownMenuItem v-if="auth.can(`${p}.edit`)" as-child>
            <RouterLink :to="{ name: `${kind}-edit`, params: { id: row.id } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
          </DropdownMenuItem>
        </DropdownMenu>
      </template>
    </DataTable>
  </div>
</template>
