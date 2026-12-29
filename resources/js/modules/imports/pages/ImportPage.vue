<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Check, Download, FileSpreadsheet, Undo2, Upload } from '@lucide/vue'
import { computed, onMounted, reactive, ref, shallowRef } from 'vue'
import { onBeforeRouteLeave, RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import EntryGrid from '@/components/grid/EntryGrid.vue'
import type { GridColumn, GridRow } from '@/components/grid/types'
import { useEntryGrid } from '@/components/grid/useEntryGrid'
import { Alert, Badge, Button, Card, CardContent, CardHeader, ChoiceGroup } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { formatDate, formatDateTime, parseTypedDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { checkImport, downloadTemplate, getImportSetup, readImport, saveImport, undoImport } from '../api'
import { importKinds } from '../kinds'
import type { ImportCheck, ImportRow, ImportRowsInput, ImportRun, ImportSetup, ImportType } from '../types'

/**
 * Add many records from an Excel file: template, upload, correct on screen, confirm. Nothing is saved
 * before the last button, and nothing at all while one row has a mistake.
 */
const props = defineProps<{ type: ImportType }>()
const kind = computed(() => importKinds[props.type])
useHead({ title: () => kind.value.title })
const confirm = useConfirm()
const PER_PAGE = 50
const countOf = (count: number) => `${count.toLocaleString()} ${count === 1 ? kind.value.one : kind.value.many}`

const setup = shallowRef<ImportSetup | null>(null)
async function loadSetup(): Promise<void> {
  try {
    setup.value = await getImportSetup(props.type)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
onMounted(loadSetup)

async function getTemplate(): Promise<void> {
  try {
    await downloadTemplate(props.type)
  } catch {
    toast.error('The template could not be downloaded. Please try again.')
  }
}

const check = shallowRef<ImportCheck | null>(null)
const ignored = ref<string[]>([])
const fileName = ref<string | null>(null)
const fileProblem = ref('')
const reading = ref(false)
const answers = reactive<Record<string, string>>({})
const done = shallowRef<ImportRun | null>(null)

const columns = computed<GridColumn[]>(() => (setup.value?.columns ?? []).map((column) => ({
  key: column.key,
  label: column.label,
  hint: column.required ? 'needed' : undefined,
  width: column.kind === 'number' ? 'w-24' : column.kind === 'date' ? 'w-28' : 'w-36',
  align: column.kind === 'number' ? 'right' as const : undefined,
  options: column.kind === 'choice' ? column.options.map((option) => ({ value: option, label: option })) : undefined,
  ...(column.kind === 'date' ? { clean: (text: string) => parseTypedDate(text) ?? text.trim(), show: (text: string) => formatDate(text) || text } : {}),
})))
const toRows = (rows: ImportRow[]): GridRow[] => rows.map((row) => ({ id: row.id, name: row.cells.name || row.cells.title || row.cells.description || `Row ${row.id}`, detail: `Row ${row.id}`, cells: row.cells }))
function take(result: ImportCheck): GridRow[] {
  check.value = result
  for (const question of result.questions) if (question.answer !== null) answers[question.key] ??= question.answer
  grid.mark(result.problems)
  return toRows(result.rows)
}
const payload = (): ImportRowsInput => ({
  rows: grid.rows.value.map((row) => ({ id: row.id, cells: Object.fromEntries(columns.value.map((column) => [column.key, grid.value(row.id, column.key)])) })),
  answers: { ...answers },
  file_name: fileName.value,
})
const grid = useEntryGrid({
  columns,
  recheck: true,
  save: async () => take(await checkImport(props.type, payload())),
  reload: async () => grid.rows.value,
})

async function onFile(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  // The same file can be chosen again after it is corrected in Excel.
  input.value = ''
  if (!file) return
  fileProblem.value = ''
  if (!/\.(xlsx|csv)$/i.test(file.name)) {
    fileProblem.value = 'Choose an Excel workbook (.xlsx) or a .csv file. Save an older .xls file as .xlsx first.'
    return
  }
  reading.value = true
  try {
    const result = await readImport(props.type, file)
    for (const key of Object.keys(answers)) delete answers[key]
    done.value = null
    fileName.value = file.name
    ignored.value = result.ignored
    grid.start(null, take(result.check))
    grid.mark(result.check.problems)
    show.value = wrongRows.value.size ? 'wrong' : 'all'
    page.value = 1
  } catch (failure) {
    const error = toApiError(failure)
    fileProblem.value = error.fields.file ?? error.message
  } finally {
    reading.value = false
  }
}

const problemCount = computed(() => Object.keys(check.value?.problems ?? {}).length)
/** By the last check, so a row does not vanish while it is being corrected. */
const wrongRows = computed(() => new Set(Object.keys(check.value?.problems ?? {}).map((key) => Number(key.slice(0, key.indexOf('|'))))))
const show = ref<'wrong' | 'all'>('all')
const page = ref(1)
const showOptions = computed(() => [
  { value: 'wrong' as const, label: `To correct (${wrongRows.value.size})` },
  { value: 'all' as const, label: `All rows (${grid.rows.value.length})` },
])
const listed = computed(() => (show.value === 'wrong' && wrongRows.value.size ? grid.rows.value.filter((row) => wrongRows.value.has(row.id)) : grid.rows.value))
const pages = computed(() => Math.max(1, Math.ceil(listed.value.length / PER_PAGE)))
const shownRows = computed(() => listed.value.slice((Math.min(page.value, pages.value) - 1) * PER_PAGE, Math.min(page.value, pages.value) * PER_PAGE))

const open = computed(() => (check.value?.questions ?? []).filter((question) => !answers[question.key]))
const matches = computed(() => (check.value?.questions ?? []).filter((question) => question.answer === null))
const ready = computed(() => !!check.value && !problemCount.value && !check.value.blocker && !open.value.length && !grid.dirty.value)
function answerAll(): void {
  for (const question of matches.value) answers[question.key] = question.options[0]!.value
}
const adding = ref(false)
async function add(): Promise<void> {
  if (!ready.value) return
  if (!(await confirm({ title: `Add ${countOf(grid.rows.value.length)}?`, description: check.value!.summary.join(', '), confirmLabel: `Add ${kind.value.many}` }))) return
  adding.value = true
  try {
    done.value = await saveImport(props.type, payload())
    check.value = null
    toast.success(`${countOf(done.value.rows)} added.`)
    void loadSetup()
  } catch (failure) {
    const error = toApiError(failure)
    const cells = Object.fromEntries(Object.entries(error.fields).filter(([key]) => key.includes('|')))
    if (Object.keys(cells).length) {
      check.value = { ...check.value!, problems: cells, ready: false }
      grid.mark(cells)
      show.value = 'wrong'
      page.value = 1
      toast.error('Nothing is saved: something changed since the last check. Correct the marked entries.')
    } else {
      toast.error(error.fields.rows ?? error.message)
    }
  } finally {
    adding.value = false
  }
}
onBeforeRouteLeave(async () => !check.value || grid.dirty.value || confirm({ title: 'Leave without adding them?', description: `Nothing from ${fileName.value ?? 'the file'} is saved yet.`, confirmLabel: 'Leave', cancelLabel: 'Stay' }))

async function undo(run: ImportRun): Promise<void> {
  if (!(await confirm({ title: `Undo this import of ${countOf(run.rows)}?`, description: kind.value.undo, confirmLabel: 'Undo the import', danger: true }))) return
  try {
    await undoImport(run.id)
    toast.success(`The import of ${countOf(run.rows)} is undone.`)
    if (done.value?.id === run.id) done.value = null
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
  void loadSetup()
}
</script>

<template>
  <div class="min-w-0">
    <PageHeader :title="kind.title" :description="kind.description">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: kind.list.label, to: { name: kind.list.name } }, { label: 'Import' }]" /></template>
    </PageHeader>

    <Alert v-if="done" tone="success" :title="`${countOf(done.rows)} added`" class="mb-4">
      <RouterLink :to="{ name: kind.list.name }" class="font-medium text-primary hover:underline">Open the {{ kind.many }} list</RouterLink>
    </Alert>

    <Card class="mb-4">
      <CardContent class="grid gap-6 pt-5 md:grid-cols-2">
        <div class="grid content-start gap-2">
          <h2 class="text-sm font-semibold">1. Fill in the template</h2>
          <p class="text-sm text-muted-foreground">One row for each {{ kind.one }}, up to {{ (setup?.most_rows ?? 1000).toLocaleString() }}. Its second sheet explains every column.</p>
          <div><Button variant="outline" @click="getTemplate"><Download aria-hidden="true" />Download the template</Button></div>
        </div>
        <div class="grid content-start gap-2">
          <h2 class="text-sm font-semibold">2. Upload it</h2>
          <p class="text-sm text-muted-foreground">Every row is checked first. Nothing is saved until you confirm.</p>
          <div>
            <label :class="['inline-flex h-10 cursor-pointer items-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground shadow-xs hover:bg-primary-hover focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ring', reading && 'pointer-events-none opacity-60']">
              <Upload class="size-4" aria-hidden="true" />{{ reading ? 'Checking the file…' : check ? 'Choose another file' : 'Choose the file' }}
              <input type="file" accept=".xlsx,.csv" class="sr-only" :disabled="reading || !setup" @change="onFile" />
            </label>
          </div>
          <p v-if="fileProblem" role="alert" class="text-sm font-medium text-danger">{{ fileProblem }}</p>
        </div>
      </CardContent>
    </Card>

    <template v-if="check">
      <Card class="mb-4">
        <CardHeader :title="`3. Check ${fileName ?? 'the rows'}`" :description="check.summary.join(' · ')" />
        <CardContent class="grid gap-4">
          <Alert v-if="check.blocker" tone="danger" title="This file cannot be added">{{ check.blocker }}</Alert>
          <Alert v-if="problemCount" tone="warning" :title="`${problemCount} ${problemCount === 1 ? 'entry needs' : 'entries need'} correcting`">
            Correct them below and press "Check again", or correct the file in Excel and upload it again.
          </Alert>
          <Alert v-else-if="!check.blocker" tone="success" title="Every row is right">{{ open.length ? 'Answer the questions, then add them.' : 'You can add them now.' }}</Alert>
          <ul v-if="check.notes.length || ignored.length" class="grid list-disc gap-1 pl-5 text-sm text-muted-foreground">
            <li v-if="ignored.length">Not read, because the template has no such columns: {{ ignored.join(', ') }}.</li>
            <li v-for="note in check.notes" :key="note">{{ note }}</li>
          </ul>
          <div v-if="check.questions.length" class="grid gap-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-semibold">Questions{{ open.length ? ` (${open.length} to answer)` : '' }}</h3>
              <Button v-if="matches.length > 1" variant="outline" size="sm" @click="answerAll">All with the same phone are one person</Button>
            </div>
            <ul class="grid max-h-80 gap-2 overflow-y-auto">
              <li v-for="question in check.questions" :key="question.key" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-md border p-3 text-sm">
                <span class="min-w-0 flex-1 basis-64">{{ question.text }}</span>
                <ChoiceGroup :block="false" :model-value="answers[question.key]" :options="question.options" :aria-label="question.text" @update:model-value="(value) => (answers[question.key] = String(value))" />
              </li>
            </ul>
          </div>
        </CardContent>
      </Card>

      <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <ChoiceGroup v-if="wrongRows.size" v-model="show" :block="false" :options="showOptions" aria-label="Rows to show" @update:model-value="page = 1" />
        <div v-if="pages > 1" class="ml-auto flex items-center gap-2 text-sm">
          <Button variant="outline" size="sm" :disabled="page <= 1" @click="page--">Previous</Button>
          <span class="tabular-nums">Page {{ Math.min(page, pages) }} of {{ pages }}</span>
          <Button variant="outline" size="sm" :disabled="page >= pages" @click="page++">Next</Button>
        </div>
      </div>
      <EntryGrid :grid="grid" :caption="`Rows of ${fileName ?? 'the file'}`" :row-label="kind.one.charAt(0).toUpperCase() + kind.one.slice(1)" :rows="shownRows" save-label="Check again" :summary="grid.dirty.value ? 'Check again after your changes' : open.length ? 'Answer the questions first' : 'Not saved yet'">
        <template #actions>
          <Button :disabled="!ready" :loading="adding" @click="add"><Check v-if="!adding" aria-hidden="true" />Add {{ countOf(grid.rows.value.length) }}</Button>
        </template>
      </EntryGrid>
    </template>

    <Card v-if="setup?.recent.length" :class="check ? 'mt-12' : 'mt-6'">
      <CardHeader title="Latest imports" />
      <CardContent>
        <ul class="grid gap-2 text-sm">
          <li v-for="run in setup.recent" :key="run.id" class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <FileSpreadsheet class="size-4 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 flex-1 basis-48"><span class="font-medium">{{ countOf(run.rows) }}</span> <span class="text-muted-foreground">{{ [run.file_name, run.by, formatDateTime(run.at)].filter(Boolean).join(' · ') }}</span></span>
            <Badge v-if="run.undone_at">Undone</Badge>
            <Button v-else variant="ghost" size="sm" @click="undo(run)"><Undo2 aria-hidden="true" />Undo</Button>
          </li>
        </ul>
      </CardContent>
    </Card>
  </div>
</template>
