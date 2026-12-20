<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Plus, RefreshCw, Save, Trash2, TriangleAlert, Users } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Input, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { cn } from '@/lib/cn'
import { toApiError, type ApiError } from '@/lib/errors'
import { getSubjectMarks, saveSubjectMarks } from '../api'
import type { MarkPart, SubjectMarks } from '../types'

/**
 * One subject's marks for a class. Each part (e.g. Theory, Oral) has a maximum; a student gets marks
 * for every part or is marked absent for it. Press Enter to move down a column. Clearing every part
 * of a student removes their marks for the subject.
 */
const props = defineProps<{ examId: number; subjectId: number }>()
const router = useRouter()
const confirm = useConfirm()

interface Cell { value: string | number; present: boolean }
/** Number inputs can hand back a number; treat the cell as text. */
const text = (value: string | number | null | undefined) => (value === null || value === undefined ? '' : String(value).trim())
interface Row { id: number; name: string; gr_no: string | null; cells: Cell[] }

const sheet = ref<SubjectMarks | null>(null)
const parts = ref<Array<{ name: string; marks: string | number }>>([])
const rows = ref<Row[]>([])
const snapshot = ref('')
const loading = ref(true)
const saving = ref(false)
const error = ref<ApiError | null>(null)
let saved = false

useHead({ title: computed(() => (sheet.value ? `${sheet.value.subject.name} marks` : 'Enter marks')) })

const state = () => JSON.stringify({ parts: parts.value, rows: rows.value.map((row) => row.cells) })
function take(result: SubjectMarks): void {
  sheet.value = result
  parts.value = result.parts.map((part) => ({ name: part.name, marks: String(part.marks) }))
  rows.value = result.students.map((student) => ({
    id: student.id, name: student.name, gr_no: student.gr_no,
    cells: result.parts.map((_, index) => {
      const mark = student.marks?.[index]
      return { value: mark && mark.present && mark.marks !== null ? String(mark.marks) : '', present: mark ? mark.present : true }
    }),
  }))
  snapshot.value = state()
}
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    take(await getSubjectMarks(props.examId, props.subjectId))
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const dirty = computed(() => !!sheet.value && state() !== snapshot.value)
onBeforeRouteLeave(async () => saved || !dirty.value || confirm({ title: 'Leave without saving?', description: 'The marks you typed are not saved yet.', confirmLabel: 'Leave', cancelLabel: 'Keep entering', danger: true }))

/** Mark parts as numbers, with any problem with them. */
const cleanParts = computed<MarkPart[]>(() => parts.value.map((part) => ({ name: part.name.trim(), marks: Number(part.marks) })))
const partProblem = computed(() => {
  const names = cleanParts.value.map((part) => part.name.toLowerCase())
  if (cleanParts.value.some((part) => !part.name)) return 'Name every part, e.g. Theory.'
  if (new Set(names).size !== names.length) return 'Two parts have the same name.'
  if (cleanParts.value.some((part) => !Number.isInteger(part.marks) || part.marks < 1 || part.marks > 1000)) return 'Give every part whole marks from 1 to 1000.'
  return null
})
const totalMarks = computed(() => cleanParts.value.reduce((sum, part) => sum + (Number.isFinite(part.marks) ? part.marks : 0), 0))
function addPart(): void {
  parts.value.push({ name: '', marks: '' })
  for (const row of rows.value) row.cells.push({ value: '', present: true })
}
function removePart(index: number): void {
  parts.value.splice(index, 1)
  for (const row of rows.value) row.cells.splice(index, 1)
}

function cellProblem(cell: Cell, index: number): string | null {
  if (!cell.present || text(cell.value) === '') return null
  const value = Number(cell.value)
  if (!Number.isFinite(value) || value < 0) return 'Enter a number'
  const max = cleanParts.value[index]?.marks
  return max !== undefined && value > max ? `Out of ${max}` : null
}
function rowFilled(row: Row): 'empty' | 'full' | 'partial' {
  const filled = row.cells.map((cell) => !cell.present || text(cell.value) !== '')
  const touched = row.cells.some((cell) => !cell.present || text(cell.value) !== '')
  if (!touched) return 'empty'
  return filled.every(Boolean) ? 'full' : 'partial'
}
function rowTotal(row: Row): number | null {
  if (rowFilled(row) !== 'full') return null
  return Math.round(row.cells.reduce((sum, cell) => sum + (cell.present ? Number(cell.value) || 0 : 0), 0) * 100) / 100
}
const problems = computed(() => {
  let cells = 0
  let partial = 0
  for (const row of rows.value) {
    cells += row.cells.filter((cell, index) => cellProblem(cell, index)).length
    if (rowFilled(row) === 'partial') partial++
  }
  return { cells, partial }
})
const counts = computed(() => ({
  full: rows.value.filter((row) => rowFilled(row) === 'full').length,
  absent: rows.value.filter((row) => row.cells.length && row.cells.every((cell) => !cell.present)).length,
}))
const blocked = computed(() => !!partProblem.value || problems.value.cells > 0 || problems.value.partial > 0)

function toggleAbsent(row: Row, index: number): void {
  const cell = row.cells[index]!
  cell.present = !cell.present
  if (!cell.present) cell.value = ''
}
function next(rowIndex: number, cellIndex: number, event: KeyboardEvent): void {
  event.preventDefault()
  document.querySelector<HTMLInputElement>(`[data-cell="${rowIndex + 1}-${cellIndex}"]`)?.focus()
}

async function save(): Promise<void> {
  if (blocked.value || !sheet.value) return
  saving.value = true
  try {
    const result = await saveSubjectMarks(props.examId, props.subjectId, {
      parts: cleanParts.value,
      students: rows.value.map((row) => ({
        id: row.id,
        marks: row.cells.map((cell) => ({ present: cell.present, marks: cell.present && text(cell.value) !== '' ? Number(text(cell.value)) : null })),
      })),
    })
    take(result)
    toast.success(`${result.subject.name} marks are saved.`)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
async function done(): Promise<void> {
  saved = !dirty.value
  await router.push({ name: 'results', query: { exam: String(props.examId), class: sheet.value ? String(sheet.value.subject.class_id) : undefined } })
}
</script>

<template>
  <div>
    <PageHeader :title="sheet ? `${sheet.subject.name} marks` : 'Enter marks'" :description="sheet ? `${sheet.exam.name} · out of ${totalMarks}` : undefined">
      <template #breadcrumbs>
        <Breadcrumbs :items="[{ label: 'Results', to: { name: 'results', query: { exam: String(examId), class: sheet ? String(sheet.subject.class_id) : undefined } } }, { label: sheet?.subject.name ?? 'Marks' }]" />
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-3" aria-busy="true"><Skeleton class="h-24 rounded-lg" /><Skeleton class="h-80 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The marks could not be loaded" :description="error.status === 404 ? 'This exam is not active any more, or the subject is not marked in exams.' : error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <div v-else-if="sheet" class="grid gap-4">
      <Card>
        <CardHeader title="Mark parts" :description="sheet.saved ? 'Changing a part changes it for every student.' : 'These come from the subject. Change them for this exam if you need to.'" />
        <CardContent class="grid gap-3">
          <div v-for="(part, index) in parts" :key="index" class="flex items-end gap-2">
            <div class="grid flex-1 gap-1.5 sm:max-w-64">
              <label :for="`part-name-${index}`" class="text-xs font-medium text-muted-foreground">Part {{ index + 1 }}</label>
              <Input :id="`part-name-${index}`" v-model="part.name" maxlength="64" placeholder="e.g. Theory" />
            </div>
            <div class="grid w-28 gap-1.5">
              <label :for="`part-marks-${index}`" class="text-xs font-medium text-muted-foreground">Out of</label>
              <Input :id="`part-marks-${index}`" v-model="part.marks" type="number" inputmode="numeric" min="1" max="1000" class="text-right" />
            </div>
            <Button v-if="parts.length > 1" variant="ghost" size="icon" :aria-label="`Remove part ${part.name || index + 1}`" @click="removePart(index)"><Trash2 aria-hidden="true" /></Button>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <Button v-if="parts.length < 10" variant="outline" size="sm" @click="addPart"><Plus aria-hidden="true" />Add a part</Button>
            <p v-if="partProblem" class="text-sm font-medium text-danger" role="alert">{{ partProblem }}</p>
          </div>
        </CardContent>
      </Card>

      <Card v-if="!rows.length">
        <EmptyState :icon="Users" title="No students in this class" description="No student was in this class in the exam's session." />
      </Card>
      <Card v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <caption class="sr-only">Marks for {{ sheet.subject.name }}</caption>
          <thead>
            <tr class="border-b bg-muted/50 text-left">
              <th scope="col" class="px-4 py-2 font-medium">Student</th>
              <th v-for="(part, index) in cleanParts" :key="index" scope="col" class="px-2 py-2 font-medium">
                {{ part.name || `Part ${index + 1}` }} <span class="font-normal text-muted-foreground">/ {{ Number.isFinite(part.marks) ? part.marks : '?' }}</span>
              </th>
              <th scope="col" class="px-4 py-2 text-right font-medium">Total / {{ totalMarks }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, rowIndex) in rows" :key="row.id" :class="cn('border-b last:border-b-0', rowFilled(row) === 'partial' && 'bg-warning-soft/40')">
              <th scope="row" class="px-4 py-2 text-left font-normal">
                <span class="block font-medium">{{ row.name }}</span>
                <span v-if="row.gr_no" class="block text-xs text-muted-foreground">{{ row.gr_no }}</span>
              </th>
              <td v-for="(cell, index) in row.cells" :key="index" class="px-2 py-2 align-top">
                <div class="flex items-center gap-1.5">
                  <Input
                    v-model="cell.value"
                    :data-cell="`${rowIndex}-${index}`"
                    type="number"
                    inputmode="decimal"
                    step="0.01"
                    min="0"
                    :max="cleanParts[index]?.marks"
                    :disabled="!cell.present"
                    :placeholder="cell.present ? '' : 'Absent'"
                    :aria-label="`${row.name}, ${cleanParts[index]?.name || `part ${index + 1}`}`"
                    :aria-invalid="!!cellProblem(cell, index) || undefined"
                    class="w-24 text-right tabular-nums"
                    @keydown.enter="(event: KeyboardEvent) => next(rowIndex, index, event)"
                  />
                  <button
                    type="button"
                    :aria-pressed="!cell.present"
                    :class="cn('h-9 rounded-md border px-2 text-xs font-medium focus-visible:outline-2 focus-visible:outline-ring', cell.present ? 'text-muted-foreground hover:bg-muted' : 'border-danger bg-danger-soft text-danger')"
                    :aria-label="`${row.name} absent in ${cleanParts[index]?.name || `part ${index + 1}`}`"
                    @click="toggleAbsent(row, index)"
                  >
                    Absent
                  </button>
                </div>
                <p v-if="cellProblem(cell, index)" class="mt-1 text-xs text-danger">{{ cellProblem(cell, index) }}</p>
              </td>
              <td class="px-4 py-2 text-right font-medium tabular-nums">
                <span v-if="rowTotal(row) !== null">{{ rowTotal(row) }}</span>
                <span v-else-if="rowFilled(row) === 'partial'" class="text-xs font-normal text-warning">Fill every part</span>
                <span v-else class="text-muted-foreground">–</span>
              </td>
            </tr>
          </tbody>
        </table>
      </Card>

      <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8">
        <div class="flex flex-wrap items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p class="mr-auto text-sm text-muted-foreground" role="status">
            <template v-if="problems.partial">{{ problems.partial }} {{ problems.partial === 1 ? 'student needs' : 'students need' }} every part filled.</template>
            <template v-else-if="problems.cells">{{ problems.cells }} {{ problems.cells === 1 ? 'mark is' : 'marks are' }} above the maximum.</template>
            <template v-else>{{ counts.full }} of {{ rows.length }} students have marks{{ counts.absent ? `, ${counts.absent} absent` : '' }}{{ dirty ? ' · not saved' : '' }}</template>
          </p>
          <Button variant="outline" @click="done">Back to results</Button>
          <Button :disabled="!dirty || blocked" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save marks</Button>
        </div>
      </div>
    </div>
  </div>
</template>
