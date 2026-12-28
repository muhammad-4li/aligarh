<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { BriefcaseBusiness, CalendarCheck, ChartColumn, Files, GraduationCap, LifeBuoy, Presentation, School, Users } from '@lucide/vue'
import { computed, reactive, ref, watch, type Component } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Combobox, Label, Select } from '@/components/ui'
import { http } from '@/lib/http'
import { useClassOptions } from '@/lib/lookups/classes'
import { listPeople } from '@/modules/attendance/api'
import type { PersonOption } from '@/modules/attendance/types'
import { useAuthStore } from '@/stores/auth'
import type { ApiResource } from '@/types/api'
import type { IdName } from '../types'

/** Choose a report and who it is about. */
useHead({ title: 'Performance reports' })
const auth = useAuthStore()
const router = useRouter()
const { classes } = useClassOptions()
const forStudents = computed(() => auth.can('student-performance.index'))
const forStaff = computed(() => auth.can('staff-performance.index'))

const choice = reactive({ student: undefined as number | undefined, teacher: undefined as number | undefined, employee: undefined as number | undefined, class: undefined as number | undefined, subject: undefined as number | undefined, dates: {} as DateRangeValue })
const students = ref<PersonOption[]>([])
watch(forStudents, async (yes) => {
  if (yes && !students.value.length) students.value = await listPeople('student').catch(() => [])
}, { immediate: true })
const teachers = ref<PersonOption[]>([])
const employees = ref<PersonOption[]>([])
watch(forStaff, async (yes) => {
  if (yes && !teachers.value.length) [teachers.value, employees.value] = await Promise.all([listPeople('teacher').catch(() => []), listPeople('employee').catch(() => [])])
}, { immediate: true })
const subjects = ref<IdName[]>([])
watch(() => choice.class, async (classId) => {
  choice.subject = undefined
  subjects.value = []
  if (!classId) return
  const { data } = await http.get<ApiResource<IdName[]>>('/lookups/subjects', { params: { class_id: classId, all: 1 } }).catch(() => ({ data: { data: [] as IdName[] } }))
  if (choice.class === classId) subjects.value = data.data
})
const people = (list: PersonOption[]) => list.map((item) => ({ value: item.id, label: item.detail ? `${item.name} (${item.detail})` : item.name }))
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const subjectOptions = computed(() => subjects.value.map((item) => ({ value: item.id, label: item.name })))

interface Report {
  key: string
  title: string
  description: string
  icon: Component
  /** What must be chosen first, or null when it can be opened. */
  missing: string | null
  to: () => RouteLocationRaw
}
const query = computed(() => ({ ...(choice.dates.from ? { from: choice.dates.from } : {}), ...(choice.dates.to ? { to: choice.dates.to } : {}) }))
const classQuery = computed(() => ({ ...query.value, ...(choice.class ? { class: choice.class } : {}) }))
const studentReports = computed<Report[]>(() => [
  { key: 'student', title: 'Student performance report', description: 'One student: score, strong and weak subjects, exams, attendance and ratings, with remarks and suggestions.', icon: GraduationCap, missing: choice.student ? null : 'Choose a student.', to: () => ({ name: 'performance-student', params: { id: choice.student }, query: query.value }) },
  { key: 'class-students', title: 'Student reports for a class', description: 'The same report for every student of a class, one page after another.', icon: Files, missing: choice.class ? null : 'Choose a class.', to: () => ({ name: 'performance-class-students', params: { id: choice.class }, query: query.value }) },
  { key: 'class', title: 'Class performance', description: 'Average of each subject, how many students do well, and every student against every subject.', icon: School, missing: choice.class ? null : 'Choose a class.', to: () => ({ name: 'performance-class', params: { id: choice.class }, query: query.value }) },
  { key: 'subject', title: 'Subject analysis', description: 'One subject of a class: average, highest, lowest, pass rate, grades and progress.', icon: ChartColumn, missing: choice.subject ? null : 'Choose a class and a subject.', to: () => ({ name: 'performance-subject', params: { id: choice.class, subject: choice.subject }, query: query.value }) },
  { key: 'attention', title: 'Students who need attention', description: 'Who needs help, why, and what to do. For the class chosen, or the whole school.', icon: LifeBuoy, missing: null, to: () => ({ name: 'performance-attention', query: classQuery.value }) },
  { key: 'attendance', title: 'Attendance analysis', description: 'By class, month and weekday, and the students who miss most.', icon: CalendarCheck, missing: null, to: () => ({ name: 'performance-attendance', query: classQuery.value }) },
])
const staffReports = computed<Report[]>(() => [
  { key: 'teacher', title: 'Teacher performance report', description: 'One teacher: attendance, periods, results of their subjects, records kept and appraisal, with remarks.', icon: Presentation, missing: choice.teacher ? null : 'Choose a teacher.', to: () => ({ name: 'performance-teacher', params: { id: choice.teacher }, query: query.value }) },
  { key: 'employee', title: 'Employee performance report', description: 'One employee: attendance, leave and appraisal, with remarks.', icon: BriefcaseBusiness, missing: choice.employee ? null : 'Choose an employee.', to: () => ({ name: 'performance-employee', params: { id: choice.employee }, query: query.value }) },
  { key: 'teachers', title: 'Teachers overview', description: 'All teachers side by side.', icon: Users, missing: null, to: () => ({ name: 'performance-teachers', query: query.value }) },
  { key: 'employees', title: 'Employees overview', description: 'All employees side by side.', icon: Users, missing: null, to: () => ({ name: 'performance-employees', query: query.value }) },
])
const groups = computed(() => [
  ...(forStudents.value ? [{ title: 'Students', reports: studentReports.value }] : []),
  ...(forStaff.value ? [{ title: 'Teachers and staff', reports: staffReports.value }] : []),
])
</script>

<template>
  <div>
    <PageHeader title="Performance reports" description="How students and staff are doing, with remarks and suggestions. Every report can be printed." />
    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
      <Card class="self-start">
        <CardHeader title="About" description="Choose what you need for the report." />
        <CardContent class="grid gap-4">
          <template v-if="forStudents">
            <div class="grid gap-1.5"><Label for="performance-student">Student</Label><Combobox id="performance-student" v-model="choice.student" :options="people(students)" placeholder="Type a name or GR number" /></div>
            <div class="grid gap-1.5"><Label for="performance-class">Class</Label><Select id="performance-class" v-model="choice.class" :options="classOptions" placeholder="Choose a class" /></div>
            <div class="grid gap-1.5"><Label for="performance-subject">Subject</Label><Select id="performance-subject" v-model="choice.subject" :options="subjectOptions" :disabled="!choice.class" :placeholder="choice.class ? 'Choose a subject' : 'Choose the class first'" /></div>
          </template>
          <template v-if="forStaff">
            <div class="grid gap-1.5"><Label for="performance-teacher">Teacher</Label><Combobox id="performance-teacher" v-model="choice.teacher" :options="people(teachers)" placeholder="Type a name" /></div>
            <div class="grid gap-1.5"><Label for="performance-employee">Employee</Label><Combobox id="performance-employee" v-model="choice.employee" :options="people(employees)" placeholder="Type a name" /></div>
          </template>
          <div class="grid gap-1.5"><Label for="performance-dates">Dates</Label><DateRangeInput id="performance-dates" v-model="choice.dates" label="Dates in the report" /><p class="text-xs text-muted-foreground">Leave empty for the whole session so far.</p></div>
        </CardContent>
      </Card>
      <div class="grid content-start gap-6">
        <section v-for="group in groups" :key="group.title">
          <h2 class="mb-3 text-sm font-semibold">{{ group.title }}</h2>
          <Card>
            <ul class="divide-y">
              <li v-for="report in group.reports" :key="report.key" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
                <component :is="report.icon" class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                <div class="min-w-0 flex-1 basis-60">
                  <p class="font-medium">{{ report.title }}</p>
                  <p class="text-sm text-muted-foreground">{{ report.description }}</p>
                </div>
                <span v-if="report.missing" class="text-xs text-muted-foreground">{{ report.missing }}</span>
                <Button variant="outline" :disabled="!!report.missing" :aria-label="`Open ${report.title}`" @click="router.push(report.to())">Open</Button>
              </li>
            </ul>
          </Card>
        </section>
      </div>
    </div>
  </div>
</template>
