<script setup lang="ts">
import { BookOpen, CalendarClock, Copy, ChevronDown, ClipboardList, Pencil, Plus, Printer, RefreshCw, TriangleAlert, UserRound, X } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { Badge, Button, Card, ChoiceGroup, DropdownMenu, DropdownMenuItem, Select, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { ALL, anyOption } from '@/lib/filters'
import { useClassOptions } from '@/lib/lookups/classes'
import { useTeacherOptions } from '@/lib/lookups/teachers'
import { useAuthStore } from '@/stores/auth'
import { listSubjects } from '../api'
import CopySubjectsDialog from '../components/CopySubjectsDialog.vue'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import type { Subject } from '../types'

useHead({ title: 'Subjects' })
const auth = useAuthStore()
const { classes, ready } = useClassOptions()
const route = useRoute()
const router = useRouter()
/** The class and filters are kept in the address (?class=2&teacher=missing), so a refresh or a shared link shows the same list. */
const param = (key: string) => computed<string | undefined>({
  get: () => (typeof route.query[key] === 'string' ? route.query[key] : undefined),
  set: (value) => void router.replace({ query: { ...route.query, [key]: value === ALL && key !== 'class' ? undefined : value } }),
})
/** A class, or "all" for every class. */
const classParam = param('class')
const everyClass = computed(() => classParam.value === ALL)
const classId = computed(() => (classParam.value && !everyClass.value ? Number(classParam.value) : undefined))
/** A teacher, or "missing" for subjects without one. */
const teacherParam = param('teacher')
const examsParam = param('exams')

const subjects = ref<Subject[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
const dialogOpen = ref(false)
const editing = ref<Subject | null>(null)

async function load(): Promise<void> {
  const wanted = classParam.value
  if (!wanted) return
  loading.value = true
  error.value = null
  try {
    const list = await listSubjects(classId.value)
    // Another class may have been chosen while this one loaded.
    if (wanted === classParam.value) subjects.value = list
  } catch (failure) {
    if (wanted === classParam.value) error.value = toApiError(failure)
  } finally {
    if (wanted === classParam.value) loading.value = false
  }
}

onMounted(async () => {
  await ready.catch(() => undefined)
  // Start on the first class, so the page is never empty.
  if (!classParam.value && classes.value.length) classParam.value = String(classes.value[0]!.id)
  else await load()
  if (!classes.value.length) loading.value = false
})
watch(classParam, load)

const classOptions = computed(() => [...classes.value.map((item) => ({ value: String(item.id), label: item.name })), anyOption('Every class')])
const nameOfClass = (id: number | undefined) => classes.value.find((item) => item.id === id)?.name ?? ''
const className = computed(() => (everyClass.value ? 'Every class' : nameOfClass(classId.value)))

const { teachers } = useTeacherOptions()
const NONE = 'missing'
const teacherOptions = computed(() => [anyOption('Any teacher'), { value: NONE, label: 'No teacher yet' }, ...teachers.value.map((item) => ({ value: String(item.id), label: item.name }))])
const examOptions = [anyOption('All'), { value: '1', label: 'With exams' }, { value: '0', label: 'No exams' }]
/** A teacher's subjects are those they are the subject teacher of or have on the timetable. */
function taughtBy(subject: Subject, id: number): boolean {
  return subject.teacher?.id === id || !!subject.sections?.some((row) => row.teacher?.id === id)
}
const shown = computed(() => subjects.value.filter((subject) =>
  (!teacherParam.value || (teacherParam.value === NONE ? !subject.teacher : taughtBy(subject, Number(teacherParam.value))))
  && (!examsParam.value || subject.examinable === (examsParam.value === '1')),
))
const filtered = computed(() => !!teacherParam.value || !!examsParam.value)
function clearFilters(): void {
  void router.replace({ query: { ...route.query, teacher: undefined, exams: undefined } })
}
/** Said on the printed page, so a part of the list is not taken for all of it. */
const filterText = computed(() => [
  teacherParam.value && teacherOptions.value.find((item) => item.value === teacherParam.value)?.label,
  examsParam.value && examOptions.find((item) => item.value === examsParam.value)?.label,
].filter((text): text is string => !!text))

const totalOf = (subject: Subject) => subject.mark_parts.reduce((sum, part) => sum + part.marks, 0)
const summary = computed(() => {
  const list = shown.value
  return {
    count: list.length,
    examinable: list.filter((item) => item.examinable).length,
    periods: list.reduce((sum, item) => sum + (item.periods_per_week ?? 0), 0),
    marks: list.filter((item) => item.examinable).reduce((sum, item) => sum + totalOf(item), 0),
    withoutTeacher: list.filter((item) => !item.teacher).length,
  }
})

function open(subject: Subject | null): void {
  editing.value = subject
  dialogOpen.value = true
}
const copyOpen = ref(false)
function onSaved(saved: Subject): void {
  if (!everyClass.value && saved.class_id !== classId.value) classParam.value = String(saved.class_id)
  else load()
}

/** Printing this class, or every class (each on its own page). */
const printing = ref<'class' | 'all'>('class')
const allClasses = ref<Array<{ name: string; subjects: Subject[] }>>([])
const preparing = ref(false)
async function print(which: 'class' | 'all'): Promise<void> {
  printing.value = which
  if (which === 'all') {
    preparing.value = true
    try {
      const all = await listSubjects()
      allClasses.value = classes.value.map((item) => ({ name: item.name, subjects: all.filter((subject) => subject.class_id === item.id) })).filter((item) => item.subjects.length)
    } catch (failure) {
      error.value = toApiError(failure)
      return
    } finally {
      preparing.value = false
    }
  }
  await nextTick()
  window.print()
  printing.value = 'class'
}
const sessionTitle = computed(() => (auth.academicSession ? `Session ${auth.academicSession.title}` : ''))
</script>

<template>
  <div>
    <PageHeader title="Subjects" description="What each class studies: the book, the subject teacher, marks and periods a week." class="print:hidden">
      <template #actions>
        <Select :model-value="classParam" :options="classOptions" class="w-44" aria-label="Class" @update:model-value="(value) => (classParam = value)" />
        <DropdownMenu v-if="shown.length" class="w-56">
          <template #trigger>
            <Button variant="outline" :loading="preparing"><Printer aria-hidden="true" />Print<ChevronDown aria-hidden="true" /></Button>
          </template>
          <DropdownMenuItem @select="print('class')"><Printer aria-hidden="true" />{{ everyClass || filtered ? 'The list shown' : `${className} only` }}</DropdownMenuItem>
          <DropdownMenuItem @select="print('all')"><ClipboardList aria-hidden="true" />Every class, a page each</DropdownMenuItem>
        </DropdownMenu>
        <Button v-if="classId && classes.length > 1 && auth.can('manage-subjects.add')" variant="outline" @click="copyOpen = true"><Copy aria-hidden="true" />Copy from a class</Button>
        <Button v-if="auth.can('manage-subjects.add')" @click="open(null)"><Plus aria-hidden="true" />Add a subject</Button>
      </template>
    </PageHeader>

    <div v-if="classes.length" class="mb-4 flex flex-wrap items-center gap-2 print:hidden">
      <Select v-model="teacherParam" :options="teacherOptions" placeholder="Any teacher" class="w-52" aria-label="Teacher" />
      <ChoiceGroup :block="false" :model-value="examsParam ?? ALL" :options="examOptions" aria-label="Exams" @update:model-value="(value) => (examsParam = value)" />
      <Button v-if="filtered" variant="ghost" size="sm" @click="clearFilters"><X aria-hidden="true" />Clear</Button>
    </div>

    <div v-if="loading" class="grid gap-3" aria-busy="true" aria-label="Loading subjects"><Skeleton v-for="n in 4" :key="n" class="h-16 rounded-lg" /></div>

    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The subjects could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="subjects.length === 0">
      <EmptyState :icon="BookOpen" :title="classes.length ? everyClass ? 'No subjects yet' : `No subjects for ${className} yet` : 'Add a class first'" :description="classes.length ? (everyClass ? 'Add the subjects each class studies.' : 'Add the subjects this class studies.') : 'Subjects belong to a class.'">
        <Button v-if="classes.length && auth.can('manage-subjects.add')" @click="open(null)"><Plus aria-hidden="true" />Add a subject</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="shown.length === 0">
      <EmptyState :icon="BookOpen" title="Nothing matches these filters"><Button variant="outline" @click="clearFilters">Clear filters</Button></EmptyState>
    </Card>

    <template v-else>
      <!-- On screen (and when printing one class) -->
      <div :class="printing === 'all' && 'print:hidden'">
        <PrintLetterhead title="Subjects" :subtitle="className" :meta="[sessionTitle, ...filterText]" />

        <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4 print:grid-cols-4 print:gap-2">
          <Card class="p-3 print:border print:border-neutral-400 print:p-2">
            <p class="text-xs text-muted-foreground print:text-neutral-600">Subjects</p>
            <p class="text-xl font-semibold tabular-nums">{{ summary.count }}</p>
          </Card>
          <Card class="p-3 print:border print:border-neutral-400 print:p-2">
            <p class="text-xs text-muted-foreground print:text-neutral-600">With exams</p>
            <p class="text-xl font-semibold tabular-nums">{{ summary.examinable }}</p>
          </Card>
          <Card class="p-3 print:border print:border-neutral-400 print:p-2">
            <p class="text-xs text-muted-foreground print:text-neutral-600">Total marks</p>
            <p class="text-xl font-semibold tabular-nums">{{ summary.marks || '–' }}</p>
          </Card>
          <Card class="p-3 print:border print:border-neutral-400 print:p-2">
            <p class="text-xs text-muted-foreground print:text-neutral-600">Periods a week</p>
            <p class="text-xl font-semibold tabular-nums">{{ summary.periods }}</p>
          </Card>
        </div>
        <p v-if="summary.withoutTeacher" class="mb-3 text-sm text-warning print:hidden">
          {{ summary.withoutTeacher }} {{ summary.withoutTeacher === 1 ? 'subject has' : 'subjects have' }} no subject teacher yet.
        </p>

        <Card class="overflow-x-auto print:overflow-visible print:border-0">
          <table class="print-table min-w-[48rem] print:min-w-0 [&_td]:border-x-0 [&_th]:border-x-0 print:[&_td]:border-x print:[&_th]:border-x">
            <caption class="sr-only">Subjects of {{ everyClass ? 'every class' : className }}</caption>
            <thead>
              <tr>
                <th scope="col" class="w-8 text-center">#</th>
                <th v-if="everyClass" scope="col">Class</th>
                <th scope="col">Subject and book</th>
                <th scope="col">Subject teacher</th>
                <th scope="col">Marks</th>
                <th scope="col">Taught in</th>
                <th scope="col" class="text-right">Periods a week</th>
                <th v-if="auth.can('manage-subjects.edit')" scope="col" class="w-10 print:hidden"><span class="sr-only">Edit</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(subject, index) in shown" :key="subject.id">
                <td class="text-center text-muted-foreground tabular-nums print:text-black">{{ index + 1 }}</td>
                <td v-if="everyClass" class="whitespace-nowrap">{{ nameOfClass(subject.class_id) }}</td>
                <td>
                  <p class="font-medium">{{ subject.name }}</p>
                  <p class="text-xs text-muted-foreground print:text-neutral-700">{{ subject.book || '–' }}</p>
                </td>
                <td>
                  <span v-if="subject.teacher" class="inline-flex items-center gap-1.5"><UserRound class="size-3.5 text-muted-foreground print:hidden" aria-hidden="true" />{{ subject.teacher.name }}</span>
                  <Badge v-else tone="warning" class="print:border-0 print:bg-transparent print:p-0 print:text-black">Not set</Badge>
                </td>
                <td>
                  <template v-if="subject.examinable">
                    <span class="font-medium tabular-nums">{{ totalOf(subject) || '–' }}</span>
                    <span v-if="subject.mark_parts.length > 1" class="block text-xs text-muted-foreground print:text-neutral-700">
                      {{ subject.mark_parts.map((part) => `${part.name} ${part.marks}`).join(' + ') }}
                    </span>
                    <span v-else-if="subject.mark_parts.length === 1" class="block text-xs text-muted-foreground print:text-neutral-700">{{ subject.mark_parts[0]!.name }}</span>
                  </template>
                  <span v-else class="text-sm text-muted-foreground print:text-neutral-700">No exams</span>
                </td>
                <td>
                  <ul v-if="subject.sections?.length" class="grid gap-0.5 text-sm">
                    <li v-for="row in subject.sections" :key="`${row.section.id}-${row.teacher?.id ?? 0}`">
                      <span class="font-medium">{{ row.section.name }}</span>
                      <span class="text-muted-foreground print:text-neutral-700"> · {{ row.teacher?.name ?? 'No teacher' }}</span>
                    </li>
                  </ul>
                  <span v-else class="text-sm text-muted-foreground print:text-neutral-700">Not on the timetable</span>
                </td>
                <td class="text-right tabular-nums">
                  <RouterLink v-if="subject.periods_per_week && auth.can('routines.index')" :to="{ name: 'timetable', query: { class: subject.class_id } }" class="inline-flex items-center gap-1 hover:underline print:no-underline">
                    <CalendarClock class="size-3.5 text-muted-foreground print:hidden" aria-hidden="true" />{{ subject.periods_per_week }}
                  </RouterLink>
                  <span v-else>{{ subject.periods_per_week ?? 0 }}</span>
                </td>
                <td v-if="auth.can('manage-subjects.edit')" class="print:hidden">
                  <Button variant="ghost" size="icon-sm" :aria-label="`Edit ${subject.name}`" @click="open(subject)"><Pencil aria-hidden="true" /></Button>
                </td>
              </tr>
            </tbody>
          </table>
        </Card>
        <PrintFooter />
      </div>

      <!-- Every class, only on paper -->
      <div v-if="printing === 'all'" class="hidden print:block">
        <section v-for="(group, index) in allClasses" :key="group.name" :class="index > 0 && 'print-break'">
          <PrintLetterhead title="Subjects" :subtitle="group.name" :meta="[sessionTitle]" />
          <table class="print-table">
            <thead>
              <tr><th class="w-8 text-center">#</th><th>Subject</th><th>Book</th><th>Subject teacher</th><th>Marks</th><th class="text-right">Periods a week</th></tr>
            </thead>
            <tbody>
              <tr v-for="(subject, row) in group.subjects" :key="subject.id">
                <td class="text-center">{{ row + 1 }}</td>
                <td class="font-medium">{{ subject.name }}</td>
                <td>{{ subject.book || '–' }}</td>
                <td>{{ subject.teacher?.name ?? 'Not set' }}</td>
                <td>{{ subject.examinable ? (subject.mark_parts.length > 1 ? `${totalOf(subject)} (${subject.mark_parts.map((part) => `${part.name} ${part.marks}`).join(' + ')})` : totalOf(subject) || '–') : 'No exams' }}</td>
                <td class="text-right">{{ subject.periods_per_week ?? 0 }}</td>
              </tr>
            </tbody>
          </table>
          <PrintFooter />
        </section>
      </div>
    </template>

    <CopySubjectsDialog v-if="classId" v-model:open="copyOpen" :classes="classes" :class-id="classId" :class-name="className" :existing="subjects" @copied="load" />
    <SubjectFormDialog v-model:open="dialogOpen" :classes="classes" :class-id="classId" :subject="editing" @saved="onSaved" />
  </div>
</template>
