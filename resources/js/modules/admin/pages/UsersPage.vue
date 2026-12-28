<script setup lang="ts">
import { LogIn, Pencil, Plus } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import DataTable from '@/components/app/DataTable.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Badge, Button, ChoiceGroup, Select } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { useTable } from '@/composables/useTable'
import { toApiError } from '@/lib/errors'
import { ALL, anyOption, choiceTag, filterSetter, idOptions, tagList } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { getUserOptions, listUsers, loginAs } from '../api'
import UserFormDialog from '../components/UserFormDialog.vue'
import type { StaffUser, StaffUserOptions } from '../types'

/** Sign-ins of teachers and employees. */
const auth = useAuthStore()
const table = useTable(listUsers, { defaultSort: 'name' })
const { state } = table
const options = ref<StaffUserOptions | null>(null)
async function loadOptions(): Promise<void> {
  if (auth.can(['users.create', 'users.edit'])) options.value = await getUserOptions().catch(() => null)
}
onMounted(loadOptions)

const typeOptions = [anyOption('Teachers and employees'), { value: 'teacher', label: 'Teachers' }, { value: 'employee', label: 'Employees' }]
const activeOptions = [anyOption('On or off'), { value: '1', label: 'Can sign in' }, { value: '0', label: 'Switched off' }]
const roleOptions = computed(() => idOptions('All roles', options.value?.roles ?? []))
const sessionOptions = computed(() => idOptions('Any session', (options.value?.sessions ?? []).map((session) => ({ id: session.id, name: session.title }))))
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('session_id', on.session_id, sessionOptions.value, 'May open'),
  )
})
const set = filterSetter(state)
const sessionTitle = (id: number) => options.value?.sessions.find((session) => session.id === id)?.title ?? `#${id}`

const formOpen = ref(false)
const editing = ref<StaffUser | null>(null)
function openForm(user: StaffUser | null): void {
  editing.value = user
  formOpen.value = true
}
function onSaved(): void {
  void table.load()
  void loadOptions()
}

/** "Log in as" (D36): work as that user until "Back to my account" in the bar at the top. */
const confirm = useConfirm()
const switching = ref(false)
async function loginAsUser(user: StaffUser): Promise<void> {
  const ok = await confirm({
    title: `Log in as ${user.name}?`,
    description: `You will see and do only what ${user.name} can, and anything you change is saved as their work. Use "Back to my account" at the top to return.`,
    confirmLabel: `Log in as ${user.name}`,
  })
  if (!ok) return
  switching.value = true
  try {
    await loginAs(user.id)
    window.location.assign('/app/')
  } catch (failure) {
    toast.error(toApiError(failure).message)
    switching.value = false
  }
}

const columns: Column[] = [
  { key: 'name', label: 'Sign-in', sort: true, primary: true },
  { key: 'person', label: 'Person', class: 'hidden md:table-cell' },
  { key: 'role', label: 'Role' },
  { key: 'sessions', label: 'Sessions', class: 'hidden lg:table-cell' },
  { key: 'active', label: 'Status' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<StaffUser & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
</script>

<template>
  <div>
    <PageHeader title="Users" :description="total === undefined ? undefined : `${total.toLocaleString()} staff ${total === 1 ? 'sign-in' : 'sign-ins'}`">
      <template #actions>
        <Button v-if="auth.can('users.create')" @click="openForm(null)"><Plus aria-hidden="true" />Give someone a sign-in</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Staff sign-ins"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No staff sign-ins yet"
      empty-description="Give teachers and employees a sign-in so they can use the system with the role you choose."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Sign-in name or email"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.type ?? ALL" :options="typeOptions" class="w-48" aria-label="Teacher or employee" @update:model-value="(value) => set({ type: value })" />
          <Select v-if="options" :model-value="state.filters.role_id ?? ALL" :options="roleOptions" class="w-36" aria-label="Role" @update:model-value="(value) => set({ role_id: value })" />
          <ChoiceGroup :block="false" :model-value="state.filters.active ?? ALL" :options="activeOptions" aria-label="Status" @update:model-value="(value) => set({ active: value })" />

          <template v-if="options" #more>
            <FormField v-slot="f" label="May open session">
              <Select v-bind="f" :model-value="state.filters.session_id ?? ALL" :options="sessionOptions" @update:model-value="(value) => set({ session_id: value })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-name="{ row }">
        <span class="block truncate font-medium">{{ row.name }}</span>
        <span class="block truncate text-xs text-muted-foreground">{{ row.email }}</span>
      </template>
      <template #cell-person="{ row }">
        {{ row.person?.name ?? '–' }} <span class="text-xs text-muted-foreground">{{ row.type === 'teacher' ? 'Teacher' : 'Employee' }}</span>
      </template>
      <template #cell-role="{ row }">{{ row.role?.name ?? '–' }}</template>
      <template #cell-sessions="{ row }">{{ row.allow_session.map(sessionTitle).join(', ') }}</template>
      <template #cell-active="{ row }"><Badge :tone="row.active ? 'success' : 'neutral'">{{ row.active ? 'Can sign in' : 'Switched off' }}</Badge></template>
      <template #cell-actions="{ row }">
        <Button
          v-if="auth.can('users.login.as') && row.active && row.id !== auth.user?.id && !auth.me?.acting_for"
          variant="ghost" size="icon-sm" :aria-label="`Log in as ${row.name}`" :disabled="switching" @click="loginAsUser(row)"
        ><LogIn aria-hidden="true" /></Button>
        <Button v-if="auth.can('users.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${row.name}`" @click="openForm(row)"><Pencil aria-hidden="true" /></Button>
      </template>
    </DataTable>

    <UserFormDialog v-model:open="formOpen" :user="editing" :options="options" @saved="onSaved" />
  </div>
</template>
