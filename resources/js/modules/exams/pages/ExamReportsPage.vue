<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ClipboardList, ExternalLink } from '@lucide/vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Checkbox, Combobox, Label, Select } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import { http } from '@/lib/http'
import { useClassOptions } from '@/lib/lookups/classes'
import { listPeople } from '@/modules/attendance/api'
import type { PersonOption } from '@/modules/attendance/types'
import { useAuthStore } from '@/stores/auth'
import type { ApiResource } from '@/types/api'
import { listActiveExams } from '../api'
import { printUrl } from '../lib'
import type { IdName } from '../types'

/** Choose a report and what it covers; it opens ready to print in a new tab. */
useHead({ title: 'Exam reports' })
const auth = useAuthStore()
const { classes } = useClassOptions()
const exams = ref<IdName[]>([])
const loadError = ref<string | null>(null)
onMounted(async () => {
  try {
    exams.value = await listActiveExams()
  } catch (failure) {
    loadError.value = toApiError(failure).message
  }
})

const choice = reactive({ exam: undefined as number | undefined, exams: [] as number[], class: undefined as number | undefined, subject: undefined as number | undefined, student: undefined as number | undefined })
watch(exams, (list) => {
  if (list.length && choice.exam === undefined) choice.exam = list.at(-1)!.id
  if (list.length && !choice.exams.length) choice.exams = list.map((exam) => exam.id)
})

const subjects = ref<IdName[]>([])
watch(() => choice.class, async (classId) => {
  choice.subject = undefined
  subjects.value = []
  if (!classId) return
  const { data } = await http.get<ApiResource<IdName[]>>('/lookups/subjects', { params: { class_id: classId } }).catch(() => ({ data: { data: [] as IdName[] } }))
  subjects.value = data.data
})

const students = ref<PersonOption[]>([])
const wantsStudents = computed(() => auth.can('exam-reports.result.transcript'))
watch(wantsStudents, async (yes) => {
  if (yes && !students.value.length) students.value = await listPeople('student').catch(() => [])
}, { immediate: true })

const examOptions = computed(() => exams.value.map((exam) => ({ value: exam.id, label: exam.name })))
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const subjectOptions = computed(() => subjects.value.map((item) => ({ value: item.id, label: item.name })))
const studentOptions = computed(() => students.value.map((item) => ({ value: item.id, label: item.detail ? `${item.name} (${item.detail})` : item.name })))
function toggleExam(id: number, on: boolean | 'indeterminate'): void {
  choice.exams = on === true ? [...new Set([...choice.exams, id])] : choice.exams.filter((item) => item !== id)
}

interface Report {
  key: string
  title: string
  description: string
  permission: string
  needs: Array<'exam' | 'exams' | 'class' | 'subject' | 'student'>
  url: () => string
}
const reports: Report[] = [
  { key: 'tabulation', title: 'Tabulation sheet', description: 'Every student of a class with marks in each subject, total, grade and position. Positions can be saved from the sheet.', permission: 'exam-reports.tabulation.sheet', needs: ['exam', 'class'], url: () => printUrl('tabulation-sheet', { exam: choice.exam, class: choice.class }) },
  { key: 'award', title: 'Award list', description: "One subject's marks for a class, part by part, for the subject teacher to sign.", permission: 'exam-reports.award.list', needs: ['exam', 'class', 'subject'], url: () => printUrl('award-list', { exam: choice.exam, class: choice.class, subject: choice.subject }) },
  { key: 'average', title: 'Average result', description: 'A class across several exams, with each exam side by side and the average.', permission: 'exam-reports.average.result', needs: ['exams', 'class'], url: () => printUrl('average-result', { exams: choice.exams, class: choice.class }) },
  { key: 'transcript', title: 'Result card', description: "One student's result card for the chosen exams, with attendance and remarks.", permission: 'exam-reports.result.transcript', needs: ['exams', 'student'], url: () => printUrl('transcript', { exams: choice.exams, student_id: choice.student }) },
  { key: 'class-transcripts', title: 'Result cards for a class', description: 'A result card for every student of the class, one per page.', permission: 'exam-reports.class.transcripts', needs: ['exams', 'class'], url: () => printUrl('class-transcripts', { exams: choice.exams, class: choice.class }) },
]
const allowed = computed(() => reports.filter((report) => auth.can(report.permission)))
const needs = computed(() => new Set(allowed.value.flatMap((report) => report.needs)))
function missing(report: Report): string | null {
  if (report.needs.includes('exam') && !choice.exam) return 'Choose an exam.'
  if (report.needs.includes('exams') && !choice.exams.length) return 'Tick at least one exam.'
  if (report.needs.includes('class') && !choice.class) return 'Choose a class.'
  if (report.needs.includes('subject') && !choice.subject) return 'Choose a subject.'
  if (report.needs.includes('student') && !choice.student) return 'Choose a student.'
  return null
}
function open(report: Report): void {
  window.open(report.url(), '_blank', 'noopener')
}
</script>

<template>
  <div>
    <PageHeader title="Exam reports" description="Each report opens in a new tab, ready to print." />

    <Card v-if="loadError"><EmptyState :icon="ClipboardList" title="The exams could not be loaded" :description="loadError" /></Card>
    <Card v-else-if="!exams.length">
      <EmptyState :icon="ClipboardList" title="No active exam" description="Reports are made from the active exams of the session you are working in." />
    </Card>

    <div v-else class="grid gap-6 lg:grid-cols-[20rem_1fr]">
      <Card class="content-start">
        <CardHeader title="Covering" />
        <CardContent class="grid gap-4">
          <div v-if="needs.has('exam')" class="grid gap-1.5">
            <Label for="report-exam">Exam</Label>
            <Select id="report-exam" v-model="choice.exam" :options="examOptions" />
          </div>
          <fieldset v-if="needs.has('exams')" class="grid gap-2">
            <legend class="mb-1.5 text-sm font-medium">Exams for result cards and averages</legend>
            <label v-for="exam in exams" :key="exam.id" class="flex items-center gap-2 text-sm">
              <Checkbox :model-value="choice.exams.includes(exam.id)" @update:model-value="(on) => toggleExam(exam.id, on)" />{{ exam.name }}
            </label>
          </fieldset>
          <div v-if="needs.has('class')" class="grid gap-1.5">
            <Label for="report-class">Class</Label>
            <Select id="report-class" v-model="choice.class" :options="classOptions" placeholder="Choose a class" />
          </div>
          <div v-if="needs.has('subject')" class="grid gap-1.5">
            <Label for="report-subject">Subject (award list)</Label>
            <Select id="report-subject" v-model="choice.subject" :options="subjectOptions" :disabled="!choice.class" placeholder="Choose a subject" />
          </div>
          <div v-if="needs.has('student')" class="grid gap-1.5">
            <Label for="report-student">Student (result card)</Label>
            <Combobox id="report-student" v-model="choice.student" :options="studentOptions" placeholder="Type a name or GR number" />
          </div>
        </CardContent>
      </Card>

      <div class="grid content-start gap-3">
        <Card v-for="report in allowed" :key="report.key">
          <CardContent class="flex flex-wrap items-center gap-3 py-4">
            <div class="min-w-0 flex-1">
              <p class="font-medium">{{ report.title }}</p>
              <p class="text-sm text-muted-foreground">{{ report.description }}</p>
            </div>
            <div class="flex flex-col items-end gap-1">
              <Button :disabled="!!missing(report)" @click="open(report)"><ExternalLink aria-hidden="true" />Open</Button>
              <p v-if="missing(report)" class="text-xs text-muted-foreground">{{ missing(report) }}</p>
            </div>
          </CardContent>
        </Card>
        <Card v-if="!allowed.length"><EmptyState :icon="ClipboardList" title="No reports for you" description="Ask an administrator if you need exam reports." /></Card>
      </div>
    </div>
  </div>
</template>
