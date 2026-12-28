<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ClipboardList, PenLine, Table2, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, RouterLink, useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Label, Select, Skeleton, Tabs } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import { getClassMarks, listActiveExams } from '../api'
import RemarksPanel from '../components/RemarksPanel.vue'
import type { ClassMarks, IdName } from '../types'

/** Pick an exam and a class to see which subjects have marks, enter marks, and write remarks. */
useHead({ title: 'Results' })
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const confirm = useConfirm()
const { classes } = useClassOptions()

const exams = ref<IdName[]>([])
onMounted(async () => {
  try {
    exams.value = await listActiveExams()
  } catch (failure) {
    error.value = toApiError(failure)
  }
})

const number = (key: string) => (typeof route.query[key] === 'string' && /^\d+$/.test(route.query[key] as string) ? Number(route.query[key]) : undefined)
const examId = computed(() => number('exam') ?? (exams.value.length === 1 ? exams.value[0]!.id : undefined))
const classId = computed(() => number('class'))
const canRemark = computed(() => auth.can('manage-result.maketranscript'))
const view = computed(() => (route.query.view === 'remarks' && canRemark.value ? 'remarks' : 'marks'))
const canEnter = computed(() => auth.can(['manage-result.make', 'manage-result.bulk.store']))
const dirty = ref(false)

async function change(patch: Record<string, string | number | undefined>): Promise<void> {
  if (dirty.value && !(await confirm({ title: 'Leave without saving?', description: 'Your remarks are not saved yet.', confirmLabel: 'Leave', danger: true }))) return
  const query: Record<string, string> = {}
  for (const [key, value] of Object.entries({ ...route.query, ...patch })) if (value !== undefined && value !== '') query[key] = String(value)
  await router.replace({ query })
}
onBeforeRouteLeave(async () => !dirty.value || confirm({ title: 'Leave without saving?', description: 'Your remarks are not saved yet.', confirmLabel: 'Leave', danger: true }))

const marks = ref<ClassMarks | null>(null)
const loading = ref(false)
const error = ref<ApiError | null>(null)
async function load(): Promise<void> {
  if (!examId.value || !classId.value) {
    marks.value = null
    return
  }
  loading.value = true
  error.value = null
  try {
    marks.value = await getClassMarks(examId.value, classId.value)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => [examId.value, classId.value], load, { immediate: true })

const examOptions = computed(() => exams.value.map((item) => ({ value: String(item.id), label: item.name })))
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const tabs = computed(() => [{ value: 'marks', label: 'Marks' }, ...(canRemark.value ? [{ value: 'remarks', label: 'Remarks' }] : [])])
function partsLine(parts: Array<{ name: string; marks: number }>, total: number): string {
  return parts.length > 1 ? `${parts.map((part) => `${part.name} ${part.marks}`).join(' + ')} = ${total}` : `Out of ${total}`
}
</script>

<template>
  <div>
    <PageHeader title="Results" description="Marks and remarks for the exams of the session you are working in." />

    <div class="mb-4 flex flex-wrap items-end gap-3">
      <div class="grid gap-1.5">
        <Label for="results-exam">Exam</Label>
        <Select id="results-exam" :model-value="examId !== undefined ? String(examId) : undefined" :options="examOptions" placeholder="Choose an exam" class="w-56" @update:model-value="(value) => change({ exam: value })" />
      </div>
      <div class="grid gap-1.5">
        <Label for="results-class">Class</Label>
        <Select id="results-class" :model-value="classId !== undefined ? String(classId) : undefined" :options="classOptions" placeholder="Choose a class" class="w-44" @update:model-value="(value) => change({ class: value })" />
      </div>
    </div>

    <Card v-if="!exams.length && !error">
      <EmptyState :icon="ClipboardList" title="No active exam" description="Add an exam for this session, or make one active, to enter marks." />
    </Card>
    <Card v-else-if="!examId || !classId">
      <EmptyState :icon="ClipboardList" title="Choose an exam and a class" description="You will see each subject and how many students have marks." />
    </Card>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The results could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Tabs v-else :model-value="view" :tabs="tabs" @update:model-value="(value) => change({ view: value === 'remarks' ? 'remarks' : undefined })">
      <template #marks>
        <Skeleton v-if="loading && !marks" class="h-56 rounded-lg" aria-busy="true" />
        <Card v-else-if="marks && !marks.subjects.length">
          <EmptyState :icon="ClipboardList" title="No subjects with marks" description="This class has no subject that is marked in exams. Turn on marks for a subject on the Subjects page." />
        </Card>
        <Card v-else-if="marks">
          <div v-if="canEnter && marks.students" class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3">
            <p class="text-sm text-muted-foreground">Enter one subject at a time below, or every subject on one sheet.</p>
            <Button as-child><RouterLink :to="{ name: 'result-class-marks', params: { exam: marks.exam.id, class: marks.class.id } }"><Table2 aria-hidden="true" />Enter all subjects</RouterLink></Button>
          </div>
          <ul class="divide-y">
            <li v-for="subject in marks.subjects" :key="subject.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
              <div class="min-w-0 flex-1">
                <p class="font-medium">{{ subject.name }}</p>
                <p class="text-sm text-muted-foreground">{{ partsLine(subject.parts, subject.total_marks) }}</p>
              </div>
              <div class="w-40">
                <p class="text-sm tabular-nums" :class="subject.entered && subject.entered >= marks.students ? 'text-success' : 'text-muted-foreground'">
                  {{ subject.entered }} of {{ marks.students }} students
                </p>
                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                  <div class="h-full rounded-full bg-primary" :style="{ width: `${marks.students ? Math.min(100, (subject.entered / marks.students) * 100) : 0}%` }" />
                </div>
              </div>
              <Button v-if="canEnter" as-child variant="outline" size="sm">
                <RouterLink :to="{ name: 'result-marks', params: { exam: marks.exam.id, subject: subject.id } }" :aria-label="`Enter marks for ${subject.name}`">
                  <PenLine aria-hidden="true" />{{ subject.entered ? 'Change marks' : 'Enter marks' }}
                </RouterLink>
              </Button>
            </li>
          </ul>
        </Card>
      </template>
      <template v-if="canRemark" #remarks>
        <RemarksPanel v-model:dirty="dirty" :exam-id="examId" :class-id="classId" />
      </template>
    </Tabs>
  </div>
</template>
