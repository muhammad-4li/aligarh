<script setup lang="ts">
import { GraduationCap, RefreshCw, TriangleAlert, Users } from '@lucide/vue'
import { computed, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card, Select, Skeleton } from '@/components/ui'
import { http } from '@/lib/http'
import { toApiError, type ApiError } from '@/lib/errors'
import { ALL, textOptions } from '@/lib/filters'
import { useClassOptions } from '@/lib/lookups/classes'
import type { ApiResource } from '@/types/api'
import EntryGrid from './EntryGrid.vue'
import type { GridChange, GridColumn, GridRow } from './types'
import { useEntryGrid } from './useEntryGrid'

/** The students of a class on one entry grid, saved to `/classes/{id}/{sheet}`. The class is kept in the address. */
const props = defineProps<{
  sheet: 'fee-sheet' | 'detail-sheet'
  caption: string
  columns: GridColumn[]
  savedText: string
  result?: { label: string; value: (id: number, text: (column: string) => string) => string }
}>()

interface ClassSheet {
  class: { id: number; name: string }
  students: Array<{ id: number; name: string; gr_no: string | null; section: string | null; cells: Record<string, string> }>
}

const route = useRoute()
const router = useRouter()
const { classes } = useClassOptions()
const classId = computed(() => (typeof route.query.class === 'string' && /^\d+$/.test(route.query.class) ? route.query.class : undefined))
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))

const data = shallowRef<ClassSheet | null>(null)
const loading = ref(false)
const error = ref<ApiError | null>(null)
function take(fresh: ClassSheet): GridRow[] {
  data.value = fresh
  return fresh.students.map((student) => ({ id: student.id, name: student.name, detail: [student.gr_no, student.section].filter(Boolean).join(' · '), cells: student.cells }))
}
const fetchSheet = async (id: string) => (await http.get<ApiResource<ClassSheet>>(`/classes/${id}/${props.sheet}`)).data.data
const grid = useEntryGrid({
  columns: computed(() => props.columns),
  save: async (changes: GridChange[]) => take((await http.put<ApiResource<ClassSheet>>(`/classes/${data.value!.class.id}/${props.sheet}`, { changes })).data.data),
  reload: async () => take(await fetchSheet(String(data.value!.class.id))),
})

async function load(): Promise<void> {
  const wanted = classId.value
  error.value = null
  section.value = ALL
  if (!wanted) return
  loading.value = true
  try {
    const fresh = await fetchSheet(wanted)
    // Another class may have been chosen while this one was on its way.
    if (wanted === classId.value) grid.start(`${props.sheet}:${wanted}`, take(fresh))
  } catch (failure) {
    if (wanted === classId.value) error.value = toApiError(failure)
  } finally {
    if (wanted === classId.value) loading.value = false
  }
}
const section = ref(ALL)
watch(classId, load, { immediate: true })

const sectionOptions = computed(() => textOptions('All sections', [...new Set((data.value?.students ?? []).map((student) => student.section).filter((name): name is string => !!name))].sort()))
const inSection = computed(() => new Set(data.value?.students.filter((student) => section.value === ALL || student.section === section.value).map((student) => student.id)))
const rows = computed(() => grid.rows.value.filter((row) => inSection.value.has(row.id)))
const lastColumn = computed(() => props.result && { label: props.result.label, value: (row: GridRow) => props.result!.value(row.id, grid.others(row.id)) })
</script>

<template>
  <div class="min-w-0">
    <div class="mb-3 flex flex-wrap items-center gap-2">
      <Select :model-value="classId" :options="classOptions" placeholder="Choose a class" class="w-44" aria-label="Class" @update:model-value="(value) => void router.replace({ query: { ...route.query, class: value } })" />
      <Select v-if="data && classId && sectionOptions.length > 2" v-model="section" :options="sectionOptions" class="w-40" aria-label="Section" />
    </div>
    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The class could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!classId || !data"><EmptyState :icon="GraduationCap" title="Choose a class" description="Its students show here, one row each." /></Card>
    <Card v-else-if="!data.students.length"><EmptyState :icon="Users" title="No students in this class" /></Card>
    <EntryGrid v-else :grid="grid" :caption="`${caption}, ${data.class.name}`" row-label="Student" :rows="rows" :result="lastColumn" @saved="toast.success(savedText)" />
  </div>
</template>
