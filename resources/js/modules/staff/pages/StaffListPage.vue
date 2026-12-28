<script setup lang="ts">
import { KeyRound, Plus, Users } from '@lucide/vue'
import { useLocalStorage } from '@vueuse/core'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import ContactActions from '@/components/app/ContactActions.vue'
import DataTable from '@/components/app/DataTable.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import TablePagination from '@/components/app/TablePagination.vue'
import type { Column } from '@/components/app/types'
import ViewToggle from '@/components/app/ViewToggle.vue'
import { Badge, Button, Card, Skeleton, Tooltip } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { formatPhone } from '@/lib/contact'
import { formatDate } from '@/lib/dates'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { listStaff } from '../api'
import StaffActions from '../components/StaffActions.vue'
import StaffCard from '../components/StaffCard.vue'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'

const props = defineProps<{ kind: StaffKind }>()
const config = computed(() => staffKinds[props.kind])
const p = computed(() => config.value.permission)
const auth = useAuthStore()
const table = useTable((params) => listStaff(config.value, params), { defaultSort: 'name' })
const { state } = table
const layout = useLocalStorage<'table' | 'cards'>(`aligarh-${props.kind}s-layout`, 'table')
const isTeacher = computed(() => config.value.kind === 'teacher')

const columns = computed<Column[]>(() => [
  { key: 'name', label: isTeacher.value ? 'Teacher' : 'Employee', sort: true, primary: true },
  { key: 'job', label: config.value.jobLabel },
  ...(isTeacher.value ? [{ key: 'teaching', label: 'Teaching', class: 'hidden lg:table-cell' }] : [{ key: 'qualification', label: 'Qualification', class: 'hidden lg:table-cell' }]),
  { key: 'phone', label: 'Contact', class: 'hidden md:table-cell' },
  { key: 'date_of_joining', label: 'Joined', sort: true, class: 'hidden xl:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
])
const rows = computed(() => table.rows.value as unknown as Array<StaffMember & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
const searchHint = computed(() => (isTeacher.value ? 'Name, phone, subject, qualification or ID card' : 'Name, phone, job or ID card'))
</script>

<template>
  <div>
    <PageHeader :title="config.many" :description="total !== undefined ? `${total.toLocaleString()} ${total === 1 ? config.one : config.many.toLowerCase()}` : undefined">
      <template #actions>
        <ViewToggle v-model="layout" cards-label="Cards with photos" />
        <Button v-if="auth.can(`${p}.add`)" as-child><RouterLink :to="{ name: `${kind}-new` }"><Plus aria-hidden="true" />Add a {{ config.one }}</RouterLink></Button>
      </template>
    </PageHeader>

    <DataTable
      v-if="layout === 'table'"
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
        <FilterBar v-model:search="state.search" :placeholder="searchHint" :active="table.hasFilters.value" @clear="table.clearFilters" />
      </template>
      <template #cell-name="{ row }">
        <div class="flex items-center gap-3">
          <StudentAvatar :name="row.name" :photo-url="row.photo_url" />
          <div class="min-w-0">
            <RouterLink v-if="auth.can(`${p}.profile`)" :to="{ name: kind, params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.name }}</RouterLink>
            <span v-else class="block truncate font-medium">{{ row.name }}</span>
            <span class="flex items-center gap-1 text-xs text-muted-foreground">
              {{ isTeacher ? row.qualification ?? '' : row.email ?? '' }}
              <Tooltip v-if="row.has_login" :text="row.login_active === false ? 'Their sign-in is switched off' : 'Can sign in to the app'">
                <KeyRound :class="['size-3.5', row.login_active === false ? 'text-warning' : '']" :aria-label="row.login_active === false ? 'Sign-in switched off' : 'Can sign in to the app'" />
              </Tooltip>
            </span>
          </div>
        </div>
      </template>
      <template #cell-job="{ row }">{{ (isTeacher ? row.subject : row.role) || '–' }}</template>
      <template #cell-teaching="{ row }">
        <div class="flex flex-wrap items-center gap-1">
          <Badge v-for="section in row.class_teacher_of ?? []" :key="section" tone="accent">Class teacher {{ section }}</Badge>
          <span class="text-xs text-muted-foreground">{{ row.subjects_count ?? 0 }} {{ row.subjects_count === 1 ? 'subject' : 'subjects' }} · {{ row.periods_count ?? 0 }} {{ row.periods_count === 1 ? 'period' : 'periods' }} a week</span>
        </div>
      </template>
      <template #cell-qualification="{ row }"><span class="line-clamp-2 max-w-56 text-sm">{{ row.qualification || '–' }}</span></template>
      <template #cell-phone="{ row }">
        <span v-if="row.phone" class="block tabular-nums">{{ formatPhone(row.phone) }}</span>
        <span v-if="row.email && isTeacher" class="block max-w-56 truncate text-xs text-muted-foreground">{{ row.email }}</span>
        <span v-if="!row.phone && !(row.email && isTeacher)">–</span>
      </template>
      <template #cell-date_of_joining="{ row }">{{ formatDate(row.date_of_joining) || '–' }}</template>
      <template #cell-actions="{ row }">
        <div class="flex items-center justify-end gap-1">
          <span class="hidden md:block"><ContactActions :name="row.name" :phone="row.phone" :email="row.email" /></span>
          <StaffActions :person="row" :kind="kind" />
        </div>
      </template>
    </DataTable>

    <!-- Cards -->
    <div v-else class="grid gap-4">
      <Card class="p-3">
        <FilterBar v-model:search="state.search" :placeholder="searchHint" :active="table.hasFilters.value" @clear="table.clearFilters" />
      </Card>
      <div v-if="table.loading.value && rows.length === 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Skeleton v-for="n in 6" :key="n" class="h-56 rounded-lg" />
      </div>
      <Card v-else-if="rows.length === 0">
        <EmptyState :icon="Users" :title="table.hasFilters.value ? 'Nothing matches this search' : `No ${config.many.toLowerCase()} yet`">
          <Button v-if="table.hasFilters.value" variant="outline" @click="table.clearFilters">Clear search</Button>
        </EmptyState>
      </Card>
      <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" :class="table.loading.value && 'opacity-60'">
        <StaffCard v-for="person in rows" :key="person.id" :person="person" :kind="kind" />
      </div>
      <Card v-if="table.meta.value && table.meta.value.total > 0">
        <TablePagination v-model:page="state.page" v-model:per-page="state.perPage" :meta="table.meta.value" />
      </Card>
    </div>
  </div>
</template>
