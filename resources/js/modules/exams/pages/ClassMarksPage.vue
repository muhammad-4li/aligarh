<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ClipboardList, RefreshCw, TriangleAlert, Users } from '@lucide/vue'
import { computed, ref, shallowRef, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import EntryGrid from '@/components/grid/EntryGrid.vue'
import type { GridColumn, GridRow } from '@/components/grid/types'
import { useEntryGrid } from '@/components/grid/useEntryGrid'
import { Button, Card, Select, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { ALL, idOptions, textOptions } from '@/lib/filters'
import { getClassMarksGrid, saveClassMarksGrid } from '../api'
import type { ClassMarksGrid } from '../types'

/** Every subject's marks of a class on one sheet. An empty cell means "not entered yet", never 0. */
const props = defineProps<{ examId: number; classId: number }>()
useHead({ title: 'Class marks' })

const sheet = shallowRef<ClassMarksGrid | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)

const ABSENT = 'A'
const cleanMark = (text: string): string => {
  const mark = text.trim()
  if (/^(a|ab|abs|absent)$/i.test(mark)) return ABSENT
  return /^\d{1,4}(\.\d{1,2})?$/.test(mark) ? String(Number(mark)) : mark
}
const subjectColumns = computed(() => (sheet.value?.subjects ?? []).map((subject) => {
  const keys = subject.parts.map((part) => `${subject.id}:${part.name}`)
  return {
    id: String(subject.id),
    columns: subject.parts.map((part, index): GridColumn => ({
      key: keys[index]!,
      group: subject.name,
      label: part.name,
      hint: `out of ${part.marks}`,
      width: 'w-20',
      align: 'right',
      inputmode: 'decimal',
      maxlength: 7,
      clean: cleanMark,
      check: (text, other) => {
        if (text === '') return keys.some((key) => other(key) !== '') ? 'Enter every part, or A' : null
        if (text.toUpperCase() === ABSENT) return null
        if (!/^\d{1,4}(\.\d{1,2})?$/.test(text)) return 'A number, or A'
        return Number(text) > part.marks ? `Out of ${part.marks}` : null
      },
    })),
  }
}))
const columns = computed(() => subjectColumns.value.flatMap((subject) => subject.columns))
const toRows = (from: ClassMarksGrid): GridRow[] => from.students.map((student) => ({
  id: student.id, name: student.name, detail: [student.gr_no, student.section].filter(Boolean).join(' · '), cells: student.cells,
}))
function take(fresh: ClassMarksGrid): GridRow[] {
  sheet.value = fresh
  return toRows(fresh)
}
const grid = useEntryGrid({
  columns,
  save: async (changes) => take(await saveClassMarksGrid(props.examId, props.classId, changes)),
  reload: async () => take(await getClassMarksGrid(props.examId, props.classId)),
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    grid.start(`marks:${props.examId}:${props.classId}`, take(await getClassMarksGrid(props.examId, props.classId)))
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => [props.examId, props.classId], load, { immediate: true })

const section = ref(ALL)
const subject = ref(ALL)
const sectionOptions = computed(() => textOptions('All sections', [...new Set((sheet.value?.students ?? []).map((student) => student.section).filter((name): name is string => !!name))].sort()))
const subjectOptions = computed(() => idOptions('All subjects', sheet.value?.subjects ?? []))
const shownColumns = computed(() => subjectColumns.value.filter((item) => subject.value === ALL || item.id === subject.value).flatMap((item) => item.columns))
const inSection = computed(() => new Set(sheet.value?.students.filter((student) => section.value === ALL || student.section === section.value).map((student) => student.id)))
const shownRows = computed(() => grid.rows.value.filter((row) => inSection.value.has(row.id)))

const outOf = computed(() => (sheet.value?.subjects ?? []).filter((item) => subject.value === ALL || String(item.id) === subject.value).reduce((sum, item) => sum + item.total_marks, 0))
const total = computed(() => ({
  label: `Total / ${outOf.value}`,
  value: (row: GridRow) => {
    const marks = shownColumns.value.map((column) => grid.value(row.id, column.key)).filter((text) => text !== '')
    return marks.length ? String(Math.round(marks.reduce((sum, text) => sum + (Number(text) || 0), 0) * 100) / 100) : '–'
  },
}))
</script>

<template>
  <div class="min-w-0">
    <PageHeader :title="sheet ? `${sheet.class.name} marks` : 'Class marks'" :description="sheet ? `${sheet.exam.name}. Type A for absent; leave a cell empty when there is no mark yet. You can paste from Excel.` : undefined">
      <template #breadcrumbs>
        <Breadcrumbs :items="[{ label: 'Results', to: { name: 'results', query: { exam: String(examId), class: String(classId) } } }, { label: sheet?.class.name ?? 'Class marks' }]" />
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-3" aria-busy="true"><Skeleton class="h-10 w-72 rounded-lg" /><Skeleton class="h-96 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The marks could not be loaded" :description="error.status === 404 ? 'This exam is not active any more, or the class is gone.' : error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!sheet?.students.length">
      <EmptyState :icon="Users" title="No students in this class" description="No student was in this class in the exam's session." />
    </Card>
    <Card v-else-if="!sheet.subjects.length">
      <EmptyState :icon="ClipboardList" title="No subjects with marks" description="Turn on exams for this class's subjects on the Subjects page." />
    </Card>

    <template v-else>
      <div class="mb-3 flex flex-wrap items-center gap-2">
        <Select v-if="sectionOptions.length > 2" v-model="section" :options="sectionOptions" class="w-40" aria-label="Section" />
        <Select v-if="sheet.subjects.length > 1" v-model="subject" :options="subjectOptions" class="w-48" aria-label="Subject" />
      </div>
      <EntryGrid :grid="grid" :caption="`Marks of ${sheet.class.name}`" row-label="Student" :columns="shownColumns" :rows="shownRows" :result="total" save-label="Save marks" @saved="toast.success('The marks are saved.')">
        <template #actions>
          <Button as-child variant="outline"><RouterLink :to="{ name: 'results', query: { exam: String(examId), class: String(classId) } }">Back to results</RouterLink></Button>
        </template>
      </EntryGrid>
    </template>
  </div>
</template>
