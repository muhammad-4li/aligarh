<script setup lang="ts">
import { EllipsisVertical, Pencil, Plus, Trash2 } from '@lucide/vue'
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Badge, Button, DropdownMenu, DropdownMenuItem, DropdownMenuSeparator, Select } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { useTable } from '@/composables/useTable'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { deleteLeave, listLeaves } from '../api'
import LeaveFormDialog from '../components/LeaveFormDialog.vue'
import { personTypes } from '../kinds'
import type { Leave } from '../types'

const auth = useAuthStore()
const confirm = useConfirm()
const table = useTable(listLeaves, { defaultSort: '-from_date' })
const { state } = table
const today = dayjs().format('YYYY-MM-DD')

const formOpen = ref(false)
const editing = ref<Leave | null>(null)
function openForm(leave: Leave | null): void {
  editing.value = leave
  formOpen.value = true
}
async function remove(leave: Leave): Promise<void> {
  const yes = await confirm({
    title: `Remove the leave of ${leave.person.name}?`,
    description: 'Attendance already taken in those days stays, but no longer shows as leave.',
    confirmLabel: 'Remove leave',
    danger: true,
  })
  if (!yes) return
  try {
    await deleteLeave(leave.id)
    toast.success('The leave is removed.')
    table.load()
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}

const ALL = 'all'
const typeOptions = [{ value: ALL, label: 'Everyone' }, ...personTypes.map((item) => ({ value: item.value, label: item.plural }))]
const whenOptions = [
  { value: ALL, label: 'Any time' },
  { value: 'current', label: 'On leave today' },
  { value: 'upcoming', label: 'Coming up' },
  { value: 'past', label: 'Over' },
]
function setFilter(key: string, value: string | undefined): void {
  state.filters = { ...state.filters, [key]: value === ALL ? undefined : value }
}

const columns: Column[] = [
  { key: 'person', label: 'Who', primary: true },
  { key: 'from_date', label: 'Days', sort: true },
  { key: 'remarks', label: 'Reason', class: 'hidden md:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Leave & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
const typeLabel = (type: string) => personTypes.find((item) => item.value === type)?.label ?? type
function dates(leave: Leave): string {
  return leave.from_date === leave.to_date ? formatDate(leave.from_date) : `${formatDate(leave.from_date, 'D MMM')} to ${formatDate(leave.to_date)}`
}
const canEdit = computed(() => auth.can('attendance-leave.edit'))
const canDelete = computed(() => auth.can('attendance-leave.delete'))
</script>

<template>
  <div>
    <PageHeader title="Leave" :description="total === undefined ? undefined : `${total.toLocaleString()} ${total === 1 ? 'leave' : 'leaves'}`">
      <template #actions>
        <Button v-if="auth.can('attendance-leave.make')" @click="openForm(null)"><Plus aria-hidden="true" />Add a leave</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Leave"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No leave yet"
      empty-description="Add leave for a student, teacher or employee. On those days their attendance shows as leave."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar v-model:search="state.search" placeholder="Name or reason" :active="table.hasFilters.value" @clear="table.clearFilters">
          <Select :model-value="state.filters.type ?? ALL" :options="typeOptions" class="w-40" aria-label="Who" @update:model-value="(v) => setFilter('type', v)" />
          <Select :model-value="state.filters.when ?? ALL" :options="whenOptions" class="w-44" aria-label="When" @update:model-value="(v) => setFilter('when', v)" />
        </FilterBar>
      </template>

      <template #cell-person="{ row }">
        <span class="block truncate font-medium">{{ row.person.name }}</span>
        <span class="flex items-center gap-1.5 truncate text-xs text-muted-foreground">
          {{ typeLabel(row.type) }}<template v-if="row.person.detail"> · {{ row.person.detail }}</template>
        </span>
      </template>
      <template #cell-from_date="{ row }">
        <span class="block whitespace-nowrap">{{ dates(row) }}</span>
        <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
          {{ row.days }} {{ row.days === 1 ? 'day' : 'days' }}
          <Badge v-if="row.from_date <= today && row.to_date >= today" tone="warning">Today</Badge>
        </span>
      </template>
      <template #cell-remarks="{ row }"><span class="line-clamp-2">{{ row.remarks ?? '–' }}</span></template>
      <template #cell-actions="{ row }">
        <DropdownMenu v-if="canEdit || canDelete">
          <template #trigger>
            <Button variant="ghost" size="icon-sm" :aria-label="`Actions for the leave of ${row.person.name}`"><EllipsisVertical aria-hidden="true" /></Button>
          </template>
          <DropdownMenuItem v-if="canEdit" @select="openForm(row)"><Pencil aria-hidden="true" />Edit</DropdownMenuItem>
          <template v-if="canDelete">
            <DropdownMenuSeparator v-if="canEdit" />
            <DropdownMenuItem class="text-danger" @select="remove(row)"><Trash2 aria-hidden="true" />Remove</DropdownMenuItem>
          </template>
        </DropdownMenu>
      </template>
    </DataTable>

    <LeaveFormDialog v-model:open="formOpen" :leave="editing" @saved="table.load" />
  </div>
</template>
