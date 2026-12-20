<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ClipboardList, Pencil, Plus, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, Skeleton } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { listExams } from '../api'
import ExamFormDialog from '../components/ExamFormDialog.vue'
import type { Exam, IdName } from '../types'

/** Exams of the session you are working in. */
useHead({ title: 'Exams' })
const auth = useAuthStore()
const exams = ref<Exam[]>([])
const kinds = ref<IdName[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    ;({ exams: exams.value, kinds: kinds.value } = await listExams())
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const formOpen = ref(false)
const editing = ref<Exam | null>(null)
function openForm(exam: Exam | null): void {
  editing.value = exam
  formOpen.value = true
}
const usedKinds = computed(() => exams.value.map((exam) => exam.kind.id))
const canAdd = computed(() => auth.can('exam.add') && usedKinds.value.length < kinds.value.length)
const today = dayjs().format('YYYY-MM-DD')
function when(exam: Exam): { label: string; tone: 'info' | 'warning' | 'neutral' } {
  if (exam.start_date > today) return { label: 'Coming up', tone: 'info' }
  if (exam.end_date >= today) return { label: 'Going on', tone: 'warning' }
  return { label: 'Over', tone: 'neutral' }
}
function dates(exam: Exam): string {
  return exam.start_date === exam.end_date ? formatDate(exam.start_date) : `${formatDate(exam.start_date, 'D MMM')} to ${formatDate(exam.end_date)}`
}
</script>

<template>
  <div>
    <PageHeader title="Exams" description="One exam of each kind in the session you are working in.">
      <template #actions>
        <Button v-if="canAdd" @click="openForm(null)"><Plus aria-hidden="true" />Add an exam</Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-3" aria-busy="true"><Skeleton v-for="n in 2" :key="n" class="h-20 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The exams could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!exams.length">
      <EmptyState :icon="ClipboardList" title="No exams in this session yet" description="Add the session's exams to enter marks and print results.">
        <Button v-if="canAdd" @click="openForm(null)"><Plus aria-hidden="true" />Add an exam</Button>
      </EmptyState>
    </Card>
    <Card v-else>
      <ul class="divide-y">
        <li v-for="exam in exams" :key="exam.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2 font-medium">
              {{ exam.name }}
              <Badge :tone="when(exam).tone">{{ when(exam).label }}</Badge>
              <Badge v-if="!exam.active" tone="neutral">Not active</Badge>
            </p>
            <p class="text-sm text-muted-foreground">
              {{ exam.kind.name }} · {{ dates(exam) }}<template v-if="exam.has_results"> · Marks entered</template>
            </p>
            <p v-if="exam.description" class="mt-1 text-sm">{{ exam.description }}</p>
          </div>
          <Button v-if="auth.can('exam.edit')" variant="outline" size="sm" :aria-label="`Edit ${exam.name}`" @click="openForm(exam)"><Pencil aria-hidden="true" />Edit</Button>
        </li>
      </ul>
    </Card>

    <p v-if="!loading && !error && exams.length && auth.can('exam.add') && !canAdd" class="mt-3 text-sm text-muted-foreground">
      This session has an exam of every kind, so no more can be added. Change an exam to reuse it.
    </p>

    <ExamFormDialog v-model:open="formOpen" :exam="editing" :kinds="kinds" :used-kinds="usedKinds" @saved="load" />
  </div>
</template>
