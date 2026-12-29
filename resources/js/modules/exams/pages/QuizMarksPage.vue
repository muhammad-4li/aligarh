<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { RefreshCw, Save, TriangleAlert, Users } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { parseCopied } from '@/components/grid/useEntryGrid'
import { Button, Card, Input, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { cn } from '@/lib/cn'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { getQuizResults, saveQuizResults } from '../api'
import type { QuizResults } from '../types'

/** A quiz's marks: a number for each student, or "Absent". Clearing a number removes the mark. */
const props = defineProps<{ id: string }>()
const auth = useAuthStore()
const confirm = useConfirm()
const canSave = computed(() => auth.can('quizresult.create'))

interface Row { id: number; name: string; gr_no: string | null; value: string | number; present: boolean }
const data = ref<QuizResults | null>(null)
const rows = ref<Row[]>([])
const snapshot = ref('')
const loading = ref(true)
const saving = ref(false)
const error = ref<ApiError | null>(null)
useHead({ title: computed(() => data.value?.quiz.title ?? 'Quiz marks') })

const text = (value: string | number) => String(value ?? '').trim()
const state = () => JSON.stringify(rows.value.map((row) => [text(row.value), row.present]))
function take(result: QuizResults): void {
  data.value = result
  rows.value = result.students.map((student) => ({
    id: student.id, name: student.name, gr_no: student.gr_no,
    value: student.marks !== null ? String(student.marks) : '', present: student.present !== false,
  }))
  snapshot.value = state()
}
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    take(await getQuizResults(props.id))
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const dirty = computed(() => !!data.value && state() !== snapshot.value)
onBeforeRouteLeave(async () => !dirty.value || confirm({ title: 'Leave without saving?', description: 'The marks you typed are not saved yet.', confirmLabel: 'Leave', danger: true }))

function problem(row: Row): string | null {
  if (!row.present || text(row.value) === '') return null
  const value = Number(text(row.value))
  if (!Number.isFinite(value) || value < 0) return 'Enter a number'
  return data.value && value > data.value.quiz.total_marks ? `Out of ${data.value.quiz.total_marks}` : null
}
const problems = computed(() => rows.value.filter((row) => problem(row)).length)
const marked = computed(() => rows.value.filter((row) => !row.present || text(row.value) !== '').length)
function toggle(row: Row): void {
  row.present = !row.present
  if (!row.present) row.value = ''
}
function next(index: number, event: KeyboardEvent): void {
  event.preventDefault()
  document.querySelector<HTMLInputElement>(`[data-row="${index + 1}"]`)?.focus()
}

/** Marks copied from Excel fill the students from this one down. With more columns, e.g. names, the last one counts. */
function paste(index: number, event: ClipboardEvent): void {
  const copied = event.clipboardData?.getData('text/plain') ?? ''
  if (!/[\t\n\r]/.test(copied.replace(/[\r\n]+$/, ''))) return
  event.preventDefault()
  const marks = parseCopied(copied).map((line) => line.at(-1)!.trim())
  let wrong = 0
  marks.slice(0, rows.value.length - index).forEach((mark, offset) => {
    const row = rows.value[index + offset]!
    const absent = /^(a|ab|abs|absent)$/i.test(mark)
    if (!absent && mark !== '' && !/^\d+(\.\d+)?$/.test(mark)) {
      wrong++
      return
    }
    row.present = !absent
    row.value = absent ? '' : mark
  })
  const over = Math.max(0, marks.length - (rows.value.length - index))
  if (wrong || over) toast.warning([wrong && `${wrong} pasted ${wrong === 1 ? 'entry is not a mark' : 'entries are not marks'} and ${wrong === 1 ? 'was' : 'were'} left out`, over && `${over} did not fit below this student`].filter(Boolean).join('; ') + '.')
  else toast.success(`${marks.length} marks pasted. Check them, then save.`)
}

async function save(): Promise<void> {
  saving.value = true
  try {
    take(await saveQuizResults(props.id, rows.value.map((row) => ({ student_id: row.id, present: row.present, marks: row.present && text(row.value) !== '' ? Number(text(row.value)) : null }))))
    toast.success('The quiz marks are saved.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader :title="data?.quiz.title ?? 'Quiz marks'" :description="data ? `${data.quiz.class?.name ?? ''}${data.quiz.section ? ` ${data.quiz.section.name}` : ''}${data.quiz.subject ? ` · ${data.quiz.subject.name}` : ''} · ${formatDate(data.quiz.date)} · out of ${data.quiz.total_marks}` : undefined">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Quizzes', to: { name: 'quizzes' } }, { label: data?.quiz.title ?? 'Marks' }]" /></template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-80 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The quiz could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!rows.length">
      <EmptyState :icon="Users" title="No students for this quiz" description="Nobody was in this class (or section) in the quiz's session." />
    </Card>
    <template v-else-if="data">
      <p v-if="canSave" class="mb-2 text-sm text-muted-foreground">You can paste a column of marks from Excel, in the order of this list. A means absent.</p>
      <Card>
        <ul class="divide-y">
          <li v-for="(row, index) in rows" :key="row.id" class="flex flex-wrap items-center gap-3 px-4 py-2.5">
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium">{{ row.name }}</p>
              <p v-if="row.gr_no" class="text-xs text-muted-foreground">{{ row.gr_no }}</p>
            </div>
            <div class="flex items-center gap-1.5">
              <Input
                v-model="row.value"
                :data-row="index"
                type="number"
                inputmode="decimal"
                step="0.5"
                min="0"
                :max="data.quiz.total_marks"
                :disabled="!row.present || !canSave"
                :placeholder="row.present ? '' : 'Absent'"
                :aria-label="`Marks for ${row.name}`"
                :aria-invalid="!!problem(row) || undefined"
                class="w-24 text-right tabular-nums"
                @keydown.enter="(event: KeyboardEvent) => next(index, event)"
                @paste="(event: ClipboardEvent) => paste(index, event)"
              />
              <button
                type="button"
                :aria-pressed="!row.present"
                :disabled="!canSave"
                :class="cn('h-9 rounded-md border px-2 text-xs font-medium focus-visible:outline-2 focus-visible:outline-ring disabled:opacity-60', row.present ? 'text-muted-foreground hover:bg-muted' : 'border-danger bg-danger-soft text-danger')"
                :aria-label="`${row.name} absent`"
                @click="toggle(row)"
              >
                Absent
              </button>
            </div>
            <p v-if="problem(row)" class="w-full text-right text-xs text-danger">{{ problem(row) }}</p>
          </li>
        </ul>
      </Card>
      <div v-if="canSave" class="sticky bottom-0 z-30 -mx-4 -mb-6 mt-4 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8">
        <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p class="mr-auto text-sm text-muted-foreground" role="status">
            {{ problems ? `${problems} ${problems === 1 ? 'mark is' : 'marks are'} above the total` : `${marked} of ${rows.length} marked${dirty ? ' · not saved' : ''}` }}
          </p>
          <Button :disabled="!dirty || problems > 0" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save marks</Button>
        </div>
      </div>
    </template>
  </div>
</template>
