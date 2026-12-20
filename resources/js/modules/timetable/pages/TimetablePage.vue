<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { CalendarClock, Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Combobox, Label, Select, Skeleton, Tabs } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useTeacherOptions } from '@/lib/lookups/teachers'
import { useAuthStore } from '@/stores/auth'
import { getTeacherTimetable, getTimetable } from '../api'
import PeriodFormDialog from '../components/PeriodFormDialog.vue'
import WeekGrid from '../components/WeekGrid.vue'
import type { Day, IdName, Period, TeacherTimetable, Timetable } from '../types'

/** The weekly timetable by class (each section its own week) or by teacher. Choices live in the address. */
useHead({ title: 'Timetable' })
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { classes } = useClassOptions()
const { teachers } = useTeacherOptions()

const number = (key: string) => (typeof route.query[key] === 'string' && /^\d+$/.test(route.query[key] as string) ? Number(route.query[key]) : undefined)
const view = computed(() => (route.query.view === 'teacher' ? 'teacher' : 'class'))
const classId = computed(() => number('class'))
const sectionId = computed(() => number('section'))
const teacherId = computed(() => number('teacher'))
function change(patch: Record<string, string | number | undefined>): void {
  const query: Record<string, string> = {}
  for (const [key, value] of Object.entries({ ...route.query, ...patch })) if (value !== undefined && value !== '') query[key] = String(value)
  router.replace({ query })
}

const timetable = ref<Timetable | null>(null)
const teacherWeek = ref<TeacherTimetable | null>(null)
const loading = ref(false)
const error = ref<ApiError | null>(null)
let request = 0
async function load(): Promise<void> {
  const mine = ++request
  error.value = null
  timetable.value = view.value === 'class' ? timetable.value : null
  if (view.value === 'class' ? classId.value === undefined : teacherId.value === undefined) {
    timetable.value = null
    teacherWeek.value = null
    return
  }
  loading.value = true
  try {
    if (view.value === 'class') timetable.value = await getTimetable(classId.value!, sectionId.value)
    else teacherWeek.value = await getTeacherTimetable(teacherId.value!)
  } catch (failure) {
    if (mine === request) error.value = toApiError(failure)
  } finally {
    if (mine === request) loading.value = false
  }
}
watch(() => [view.value, classId.value, sectionId.value, teacherId.value], load, { immediate: true })

const NONE = 'all'
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const sectionOptions = computed(() => [
  { value: NONE, label: 'All sections' },
  ...(classes.value.find((item) => item.id === classId.value)?.sections ?? []).map((item) => ({ value: String(item.id), label: item.name })),
])
const teacherOptions = computed(() => teachers.value.map((item) => ({ value: item.id, label: item.name })))

const canAdd = computed(() => auth.can('routines.add'))
const canEdit = computed(() => auth.can('routines.edit'))
const canDelete = computed(() => auth.can('routines.delete'))

const dialog = ref<{ open: boolean; section: IdName & { periods: Period[] }; period: Period | null; day?: Day } | null>(null)
function openAdd(section: IdName & { periods: Period[] }, day: Day): void {
  dialog.value = { open: true, section, period: null, day }
}
function openEdit(section: IdName & { periods: Period[] }, period: Period): void {
  dialog.value = { open: true, section, period }
}
const dialogOpen = computed({
  get: () => dialog.value?.open ?? false,
  set: (value: boolean) => dialog.value && (dialog.value.open = value),
})

function print(): void {
  window.print()
}
const tabs = [{ value: 'class', label: 'By class' }, { value: 'teacher', label: "By teacher" }]
const hasPeriods = computed(() => (view.value === 'class' ? timetable.value?.sections.some((s) => s.periods.length) : teacherWeek.value?.periods.length) ?? false)
</script>

<template>
  <div>
    <PageHeader title="Timetable" description="The periods of each week, by section or by teacher.">
      <template #actions>
        <Button v-if="auth.can('routines.print') && hasPeriods" variant="outline" @click="print"><Printer aria-hidden="true" />Print</Button>
      </template>
    </PageHeader>

    <Tabs :model-value="view" :tabs="tabs" @update:model-value="(value) => change({ view: value === 'teacher' ? 'teacher' : undefined })">
      <template v-for="tab in ['class', 'teacher']" :key="tab" #[tab]>
        <div class="grid gap-4">
          <div class="flex flex-wrap items-end gap-3 print:hidden">
            <template v-if="tab === 'class'">
              <div class="grid gap-1.5">
                <Label for="timetable-class">Class</Label>
                <Select id="timetable-class" :model-value="classId !== undefined ? String(classId) : undefined" :options="classOptions" placeholder="Choose a class" class="w-44" @update:model-value="(value) => change({ class: value, section: undefined })" />
              </div>
              <div class="grid gap-1.5">
                <Label for="timetable-section">Section</Label>
                <Select id="timetable-section" :model-value="sectionId !== undefined ? String(sectionId) : NONE" :options="sectionOptions" :disabled="classId === undefined" class="w-40" @update:model-value="(value) => change({ section: value === NONE ? undefined : value })" />
              </div>
            </template>
            <div v-else class="grid gap-1.5">
              <Label for="timetable-teacher">Teacher</Label>
              <Combobox id="timetable-teacher" :model-value="teacherId" :options="teacherOptions" placeholder="Type a teacher's name" class="w-64" @update:model-value="(value) => change({ teacher: value })" />
            </div>
          </div>

          <Card v-if="tab === 'class' ? classId === undefined : teacherId === undefined">
            <EmptyState :icon="CalendarClock" :title="tab === 'class' ? 'Choose a class' : 'Choose a teacher'" :description="tab === 'class' ? 'Each section of the class shows its own week.' : 'See every period the teacher has, in all classes.'" />
          </Card>
          <Skeleton v-else-if="loading && !(tab === 'class' ? timetable : teacherWeek)" class="h-72 rounded-lg" aria-busy="true" />
          <Card v-else-if="error">
            <EmptyState :icon="TriangleAlert" title="The timetable could not be loaded" :description="error.message">
              <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
            </EmptyState>
          </Card>

          <template v-else-if="tab === 'class' && timetable">
            <Card v-if="!timetable.sections.length">
              <EmptyState :icon="CalendarClock" title="This class has no sections" description="Add a section on the Classes and sections page first." />
            </Card>
            <Card v-for="section in timetable.sections" :key="section.id" class="print:break-after-page print:border-0 print:shadow-none">
              <CardHeader :title="`${timetable.class.name}, Section ${section.name}`" :description="`${section.periods.length} ${section.periods.length === 1 ? 'period' : 'periods'} a week`" />
              <CardContent>
                <WeekGrid :periods="section.periods" :can-add="canAdd" :can-edit="canEdit" @add="(day) => openAdd(section, day)" @edit="(period) => openEdit(section, period)" />
              </CardContent>
            </Card>
          </template>

          <Card v-else-if="tab === 'teacher' && teacherWeek" class="print:border-0 print:shadow-none">
            <CardHeader :title="teacherWeek.teacher.name" :description="`${teacherWeek.periods.length} ${teacherWeek.periods.length === 1 ? 'period' : 'periods'} a week`" />
            <CardContent>
              <WeekGrid :periods="teacherWeek.periods" show-class />
            </CardContent>
          </Card>
        </div>
      </template>
    </Tabs>

    <PeriodFormDialog
      v-if="dialog && timetable"
      v-model:open="dialogOpen"
      :class-id="timetable.class.id"
      :section="dialog.section"
      :subjects="timetable.subjects"
      :periods="dialog.section.periods"
      :period="dialog.period"
      :day="dialog.day"
      :can-delete="canDelete"
      @saved="load"
      @deleted="load"
    />
  </div>
</template>
