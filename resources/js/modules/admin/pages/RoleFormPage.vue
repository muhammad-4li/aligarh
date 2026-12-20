<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { RefreshCw, Save, Search, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, Checkbox, Input, Label, Skeleton, Switch } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { getPermissionCatalogue, getRole, saveRole } from '../api'
import type { PermissionGroup, RoleDetail } from '../types'

/**
 * Add a role or change what one may do. What a ticked permission needs is given along with it,
 * and shown as "included".
 */
const props = defineProps<{ id?: number }>()
const auth = useAuthStore()
const router = useRouter()
const confirm = useConfirm()
const editing = computed(() => props.id !== undefined)
const canSave = computed(() => auth.can(editing.value ? 'roles.edit' : 'roles.create'))

const role = ref<RoleDetail | null>(null)
const groups = ref<PermissionGroup[]>([])
const name = ref('')
const ticked = ref(new Set<string>())
const applyToAll = ref(false)
const search = ref('')
const loading = ref(true)
const error = ref<ApiError | null>(null)
const saving = ref(false)
const snapshot = ref('')
let saved = false
useHead({ title: computed(() => (role.value ? `Role ${role.value.name}` : editing.value ? 'Role' : 'New role')) })

const current = () => JSON.stringify([name.value, [...ticked.value].sort(), applyToAll.value])
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const [catalogue, detail] = await Promise.all([canSave.value ? getPermissionCatalogue() : Promise.resolve([]), props.id ? getRole(props.id) : Promise.resolve(null)])
    groups.value = catalogue
    role.value = detail
    name.value = detail?.name ?? ''
    ticked.value = new Set(detail?.permissions ?? [])
    snapshot.value = current()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })
const dirty = computed(() => !loading.value && current() !== snapshot.value)
onBeforeRouteLeave(async () => saved || !dirty.value || confirm({ title: 'Leave without saving?', description: 'Your changes to the role are not saved yet.', confirmLabel: 'Leave', danger: true }))

/** Everything a ticked permission needs, followed all the way down. */
const needsOf = computed(() => new Map(groups.value.flatMap((group) => group.permissions.map((item) => [item.name, item.needs] as const))))
const included = computed(() => {
  const found = new Set<string>()
  const visit = (permission: string) => {
    for (const need of needsOf.value.get(permission) ?? []) {
      if (!found.has(need)) {
        found.add(need)
        visit(need)
      }
    }
  }
  ticked.value.forEach(visit)
  return found
})
const visibleGroups = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
  if (!words.length) return groups.value
  return groups.value
    .map((group) => ({ ...group, permissions: group.permissions.filter((item) => words.every((word) => `${group.module} ${item.label} ${item.name}`.toLowerCase().includes(word))) }))
    .filter((group) => group.permissions.length)
})
function toggle(permission: string, on: boolean | 'indeterminate'): void {
  const next = new Set(ticked.value)
  if (on === true) next.add(permission)
  else next.delete(permission)
  ticked.value = next
}
function toggleGroup(group: PermissionGroup, on: boolean): void {
  const next = new Set(ticked.value)
  for (const item of group.permissions) on ? next.add(item.name) : next.delete(item.name)
  ticked.value = next
}
const groupState = (group: PermissionGroup) => {
  const count = group.permissions.filter((item) => ticked.value.has(item.name)).length
  return count === 0 ? false : count === group.permissions.length ? true : 'indeterminate'
}
const total = computed(() => new Set([...ticked.value, ...included.value]).size)

async function save(): Promise<void> {
  if (!editing.value && !name.value.trim()) return void toast.error('Enter a name for the role.')
  if (applyToAll.value && !(await confirm({ title: 'Give every role these permissions?', description: 'Every role except Developer gets exactly these permissions, replacing what each has now.', confirmLabel: 'Give to every role', danger: true }))) return
  saving.value = true
  try {
    const result = await saveRole(props.id ?? null, { ...(editing.value ? {} : { name: name.value.trim() }), permissions: [...ticked.value], ...(applyToAll.value ? { apply_to_all_roles: true } : {}) })
    saved = true
    toast.success(editing.value ? `The ${result.name} role is saved. People with it see the change when they next load a page.` : `The ${result.name} role is added.`)
    if (editing.value) {
      role.value = result
      applyToAll.value = false
      snapshot.value = current()
      saved = false
    } else await router.push({ name: 'role', params: { id: result.id } })
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader :title="role ? role.name : 'New role'" :description="role ? `${role.users} ${role.users === 1 ? 'person has' : 'people have'} this role.` : 'Choose what people with this role may see and do.'">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Roles', to: { name: 'roles' } }, { label: role?.name ?? 'New' }]" /></template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'This role does not exist' : 'The role could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!canSave && role">
      <CardContent class="grid gap-2 pt-5 text-sm">
        <p class="text-muted-foreground">You may look at this role but not change it.</p>
        <div class="flex flex-wrap gap-1.5"><Badge v-for="permission in role.permissions" :key="permission">{{ permission }}</Badge></div>
      </CardContent>
    </Card>
    <div v-else class="grid gap-4 lg:grid-cols-[1fr_18rem]">
      <div class="grid content-start gap-4">
        <Card v-if="!editing">
          <CardContent class="grid max-w-md gap-1.5 pt-5"><Label for="role-name">Name</Label><Input id="role-name" v-model="name" maxlength="125" placeholder="e.g. Accountant" /></CardContent>
        </Card>
        <div class="relative">
          <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
          <Input v-model="search" type="search" placeholder="Find a permission, e.g. fee or attendance" aria-label="Find a permission" class="pl-9" />
        </div>
        <Card v-for="group in visibleGroups" :key="group.module">
          <CardContent class="grid gap-2 py-4">
            <label class="flex items-center gap-2 font-medium">
              <Checkbox :model-value="groupState(group)" :aria-label="`All of ${group.module}`" @update:model-value="(on) => toggleGroup(group, on === true)" />{{ group.module }}
            </label>
            <div class="grid gap-x-6 gap-y-1.5 pl-6 sm:grid-cols-2">
              <label v-for="item in group.permissions" :key="item.name" class="flex items-center gap-2 text-sm">
                <Checkbox :model-value="ticked.has(item.name)" @update:model-value="(on) => toggle(item.name, on)" />
                <span>{{ item.label }}</span>
                <Badge v-if="!ticked.has(item.name) && included.has(item.name)" tone="info">Included</Badge>
              </label>
            </div>
          </CardContent>
        </Card>
        <Card v-if="!visibleGroups.length"><EmptyState :icon="Search" title="No permission matches" /></Card>
      </div>
      <Card class="content-start lg:sticky lg:top-20">
        <CardContent class="grid gap-3 pt-5 text-sm">
          <p><b class="tabular-nums">{{ total }}</b> {{ total === 1 ? 'permission' : 'permissions' }}, counting what the ticked ones need.</p>
          <label v-if="editing && auth.me?.user.is_developer" class="flex items-center gap-2"><Switch v-model="applyToAll" aria-label="Give every role these permissions" />Give every role these permissions</label>
          <Button :disabled="editing && !dirty" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />{{ editing ? 'Save role' : 'Add role' }}</Button>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
