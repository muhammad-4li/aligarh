<script setup lang="ts">
import { RefreshCw, Save, Search, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card, CardContent, Checkbox, Input, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { getModuleSettings, saveModuleSettings } from '../../api'
import type { ModuleSettings } from '../../types'

/** Which parts of the app this school uses. Switching one off takes it away from every role but Developer. */
const emit = defineEmits<{ dirty: [dirty: boolean] }>()
const confirm = useConfirm()

const settings = ref<ModuleSettings | null>(null)
const ticked = ref(new Set<string>())
const snapshot = ref('')
const loading = ref(true)
const error = ref<ApiError | null>(null)
const saving = ref(false)
const search = ref('')

const current = () => JSON.stringify([...ticked.value].sort())
function fill(value: ModuleSettings): void {
  settings.value = value
  ticked.value = new Set(value.allowed)
  snapshot.value = current()
}
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    fill(await getModuleSettings())
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
const dirty = computed(() => !!settings.value && current() !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })

const label = (module: string) => module.replace(/[-_]/g, ' ').replace(/^\w/, (letter) => letter.toUpperCase())
const groups = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter(Boolean)
  return (settings.value?.groups ?? [])
    .map((group) => ({
      ...group,
      title: label(group.module),
      permissions: words.length && !words.every((word) => group.module.toLowerCase().includes(word))
        ? group.permissions.filter((item) => words.every((word) => `${item.label} ${item.name}`.toLowerCase().includes(word)))
        : group.permissions,
    }))
    .filter((group) => group.permissions.length)
})
function toggle(name: string, on: boolean): void {
  const next = new Set(ticked.value)
  if (on) next.add(name)
  else next.delete(name)
  ticked.value = next
}
function toggleGroup(names: string[], on: boolean): void {
  const next = new Set(ticked.value)
  names.forEach((name) => (on ? next.add(name) : next.delete(name)))
  ticked.value = next
}
const groupState = (names: string[]) => {
  const count = names.filter((name) => ticked.value.has(name)).length
  return count === 0 ? false : count === names.length ? true : ('indeterminate' as const)
}
const removed = computed(() => (settings.value?.allowed ?? []).filter((name) => !ticked.value.has(name)))

async function save(): Promise<void> {
  if (removed.value.length) {
    const ok = await confirm({
      title: `Switch off ${removed.value.length.toLocaleString()} ${removed.value.length === 1 ? 'permission' : 'permissions'}?`,
      description: 'Every role except Developer loses them. Ticking them again later does not give them back to the roles; you add them again under Roles.',
      confirmLabel: 'Switch off',
      danger: true,
    })
    if (!ok) return
  }
  saving.value = true
  try {
    fill(await saveModuleSettings([...ticked.value]))
    toast.success('The modules are saved.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
  <Card v-else-if="error">
    <EmptyState :icon="TriangleAlert" title="The modules could not be loaded" :description="error.message">
      <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
    </EmptyState>
  </Card>
  <div v-else-if="settings" class="grid gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="relative w-full max-w-sm">
        <Search class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <Input v-model="search" type="search" class="pl-8" placeholder="Find, e.g. library" aria-label="Find a module or permission" />
      </div>
      <div class="flex items-center gap-3">
        <span class="text-sm text-muted-foreground">{{ ticked.size.toLocaleString() }} switched on</span>
        <Button :loading="saving" :disabled="!dirty" @click="save"><Save aria-hidden="true" />Save modules</Button>
      </div>
    </div>
    <EmptyState v-if="!groups.length" title="Nothing matches" description="Try another word." />
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <Card v-for="group in groups" :key="group.module">
        <CardContent class="grid gap-2 pt-4">
          <label class="flex items-center gap-2 border-b pb-2 font-medium">
            <Checkbox
              :model-value="groupState(group.permissions.map((item) => item.name))"
              :aria-label="`All of ${group.title}`"
              @update:model-value="(on) => toggleGroup(group.permissions.map((item) => item.name), on === true)"
            />
            {{ group.title }}
          </label>
          <label v-for="item in group.permissions" :key="item.name" class="flex items-start gap-2 text-sm">
            <Checkbox class="mt-0.5" :model-value="ticked.has(item.name)" @update:model-value="(on) => toggle(item.name, on === true)" />
            <span>{{ item.label }}</span>
          </label>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
