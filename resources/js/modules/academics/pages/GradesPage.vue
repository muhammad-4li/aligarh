<script setup lang="ts">
import NumberInput from '@/components/app/NumberInput.vue'
import { Plus, RefreshCw, Save, Trash2, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Alert, Button, Card, Input, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { listGrades, saveGrades } from '../api'
import type { GradeRow } from '../types'

const auth = useAuthStore()
const confirm = useConfirm()
const canEdit = computed(() => auth.can('exam-grades.update'))

type Row = { from: string; to: string; grade: string; name: string }
const rows = ref<Row[]>([])
const saved = ref('')
const loading = ref(true)
const saving = ref(false)
const loadError = ref<ApiError | null>(null)
const errors = ref<Record<string, string>>({})

const toRows = (grades: GradeRow[]): Row[] => grades.map((g) => ({ from: String(g.from_percent), to: String(g.to_percent), grade: g.grade, name: g.name }))
const dirty = computed(() => JSON.stringify(rows.value) !== saved.value)

async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    rows.value = toRows(await listGrades())
    saved.value = JSON.stringify(rows.value)
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function addRow(): void {
  const lowest = rows.value.reduce((min, row) => Math.min(min, Number(row.from) || 0), 100)
  rows.value.push({ from: '0', to: String(Math.max(lowest - 0.01, 0)), grade: '', name: '' })
}

/** Checks in the browser first, so mistakes show at once; the server checks again. */
function check(): boolean {
  const found: Record<string, string> = {}
  rows.value.forEach((row, i) => {
    const from = Number(row.from)
    const to = Number(row.to)
    if (row.from === '' || Number.isNaN(from) || from < 0 || from > 100) found[`grades.${i}.from_percent`] = 'Enter 0 to 100.'
    if (row.to === '' || Number.isNaN(to) || to < 0 || to > 100) found[`grades.${i}.to_percent`] = 'Enter 0 to 100.'
    else if (to < from) found[`grades.${i}.to_percent`] = 'Must be at least the "from" value.'
    if (!row.grade.trim()) found[`grades.${i}.grade`] = 'Enter the grade, e.g. A+.'
    if (!row.name.trim()) found[`grades.${i}.name`] = 'Enter a word for it, e.g. Excellent.'
  })
  const sorted = rows.value.map((row, i) => ({ ...row, i })).sort((a, b) => Number(a.from) - Number(b.from))
  for (let k = 1; k < sorted.length; k++) {
    if (Number(sorted[k]!.from) <= Number(sorted[k - 1]!.to)) found[`grades.${sorted[k]!.i}.from_percent`] = `Overlaps grade ${sorted[k - 1]!.grade || 'above'}.`
  }
  errors.value = found
  return Object.keys(found).length === 0
}

async function save(): Promise<void> {
  if (rows.value.length === 0) return void toast.error('Add at least one grade.')
  if (!check()) return
  saving.value = true
  try {
    const result = await saveGrades(rows.value.map((row) => ({ from_percent: Number(row.from), to_percent: Number(row.to), grade: row.grade.trim(), name: row.name.trim() })))
    rows.value = toRows(result)
    saved.value = JSON.stringify(rows.value)
    toast.success('The grade scale is saved.')
  } catch (failure) {
    const error = toApiError(failure)
    if (error.isValidation) errors.value = error.fields as Record<string, string>
    else toast.error(error.message)
  } finally {
    saving.value = false
  }
}

/** Percentages that no grade covers, shown as a warning. */
const gaps = computed(() => {
  const sorted = [...rows.value].map((row) => ({ from: Number(row.from), to: Number(row.to) })).filter((r) => !Number.isNaN(r.from) && !Number.isNaN(r.to)).sort((a, b) => a.from - b.from)
  const found: string[] = []
  let next = 0
  for (const range of sorted) {
    if (range.from - next > 0.011) found.push(`${next} to ${range.from}`)
    next = Math.max(next, range.to + 0.01)
  }
  if (sorted.length && next < 100) found.push(`${Math.round(next * 100) / 100} to 100`)
  return found
})

onBeforeRouteLeave(async () => {
  if (!canEdit.value || !dirty.value) return true
  return confirm({ title: 'Leave without saving?', description: 'The changes to the grade scale will be lost.', confirmLabel: 'Leave', cancelLabel: 'Keep editing', danger: true })
})
</script>

<template>
  <div>
    <PageHeader title="Exam grades" description="Which percentage gives which grade on result cards.">
      <template v-if="canEdit" #actions>
        <Button variant="outline" @click="addRow"><Plus aria-hidden="true" />Add a grade</Button>
        <Button :loading="saving" :disabled="!dirty" @click="save"><Save v-if="!saving" aria-hidden="true" />Save grades</Button>
      </template>
    </PageHeader>

    <div v-if="loading" aria-busy="true" aria-label="Loading grades"><Skeleton class="h-64 rounded-lg" /></div>

    <Card v-else-if="loadError">
      <EmptyState :icon="TriangleAlert" title="The grades could not be loaded" :description="loadError.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <template v-else>
      <Alert v-if="gaps.length && rows.length" tone="warning" title="Some percentages have no grade" class="mb-4">
        <p>No grade covers {{ gaps.join(' and ') }} percent. Results in that range would show no grade.</p>
      </Alert>
      <Card>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <caption class="sr-only">Grade scale</caption>
            <thead class="bg-muted/60 text-xs text-muted-foreground uppercase">
              <tr>
                <th scope="col" class="h-9 px-4 text-left font-semibold">From %</th>
                <th scope="col" class="px-3 text-left font-semibold">To %</th>
                <th scope="col" class="px-3 text-left font-semibold">Grade</th>
                <th scope="col" class="px-3 text-left font-semibold">Remark</th>
                <th v-if="canEdit" scope="col" class="px-4"><span class="sr-only">Remove</span></th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <tr v-for="(row, i) in rows" :key="i" class="align-top">
                <td class="px-4 py-2">
                  <NumberInput v-model="row.from" :decimals="2" maxlength="6" class="w-24" :disabled="!canEdit" :aria-label="`From percent, row ${i + 1}`" :aria-invalid="!!errors[`grades.${i}.from_percent`] || undefined" />
                  <p v-if="errors[`grades.${i}.from_percent`]" class="mt-1 text-xs text-danger">{{ errors[`grades.${i}.from_percent`] }}</p>
                </td>
                <td class="px-3 py-2">
                  <NumberInput v-model="row.to" :decimals="2" maxlength="6" class="w-24" :disabled="!canEdit" :aria-label="`To percent, row ${i + 1}`" :aria-invalid="!!errors[`grades.${i}.to_percent`] || undefined" />
                  <p v-if="errors[`grades.${i}.to_percent`]" class="mt-1 text-xs text-danger">{{ errors[`grades.${i}.to_percent`] }}</p>
                </td>
                <td class="px-3 py-2">
                  <Input v-model="row.grade" maxlength="2" class="w-20" :disabled="!canEdit" :aria-label="`Grade, row ${i + 1}`" :aria-invalid="!!errors[`grades.${i}.grade`] || undefined" />
                  <p v-if="errors[`grades.${i}.grade`]" class="mt-1 text-xs text-danger">{{ errors[`grades.${i}.grade`] }}</p>
                </td>
                <td class="px-3 py-2">
                  <Input v-model="row.name" maxlength="11" class="w-40" :disabled="!canEdit" :aria-label="`Remark, row ${i + 1}`" :aria-invalid="!!errors[`grades.${i}.name`] || undefined" />
                  <p v-if="errors[`grades.${i}.name`]" class="mt-1 text-xs text-danger">{{ errors[`grades.${i}.name`] }}</p>
                </td>
                <td v-if="canEdit" class="px-4 py-2 text-right">
                  <Button variant="ghost" size="icon-sm" :aria-label="`Remove grade ${row.grade || i + 1}`" @click="rows.splice(i, 1)"><Trash2 aria-hidden="true" /></Button>
                </td>
              </tr>
              <tr v-if="rows.length === 0"><td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No grades yet.</td></tr>
            </tbody>
          </table>
        </div>
      </Card>
    </template>
  </div>
</template>
