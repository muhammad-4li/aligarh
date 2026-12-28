<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { CalendarRange, RefreshCw, RotateCcw, Save, TriangleAlert, Users } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import MonthInput from '@/components/app/MonthInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Input, Label, Select, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { getStudentReviews, saveStudentReviews } from '../api'
import RatingInput from '../components/RatingInput.vue'
import type { Ratings, ReviewsQuery, ReviewStudent, StudentReviews } from '../types'

/**
 * A class's ratings for one month, a row per student. Every point is rated or none. Month, class and
 * section live in the address, as on the attendance page.
 */
useHead({ title: 'Student reviews' })
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const confirm = useConfirm()
const { classes } = useClassOptions()

const session = computed(() => auth.me?.academic_session ?? null)
/** The newest month that can be rated: this month, or the last one of a session that is over. */
const latest = computed(() => {
  const now = dayjs().format('YYYY-MM')
  const end = session.value?.end?.slice(0, 7)
  return end && end < now ? end : now
})
const text = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : '')
const number = (key: string) => (/^\d+$/.test(text(key)) ? Number(text(key)) : undefined)
const month = computed(() => (/^\d{4}-\d{2}$/.test(text('month')) ? text('month') : latest.value))
const classId = computed(() => number('class'))
const sectionId = computed(() => number('section'))
const query = computed<ReviewsQuery | null>(() => (classId.value === undefined ? null : { month: month.value, class_id: classId.value, section_id: sectionId.value }))

interface Row { student: ReviewStudent; ratings: Ratings; comment: string }
const sheet = ref<StudentReviews | null>(null)
const rows = ref<Row[]>([])
const loading = ref(false)
const saving = ref(false)
const error = ref<ApiError | null>(null)

function take(result: StudentReviews | null): void {
  sheet.value = result
  rows.value = (result?.students ?? []).map((student) => ({ student, ratings: { ...student.ratings }, comment: student.comment ?? '' }))
}
let request = 0
async function load(): Promise<void> {
  const mine = ++request
  error.value = null
  if (!query.value) return take(null)
  loading.value = true
  try {
    const result = await getStudentReviews(query.value)
    if (mine === request) take(result)
  } catch (failure) {
    if (mine === request) {
      error.value = toApiError(failure)
      take(null)
    }
  } finally {
    if (mine === request) loading.value = false
  }
}
watch(() => JSON.stringify(query.value), load, { immediate: true })

const points = computed(() => sheet.value?.points ?? [])
const given = (row: Row) => points.value.filter((point) => row.ratings[point.key]).length
const complete = (row: Row) => given(row) === points.value.length
/** Some points rated and some not, or a comment without ratings: it cannot be saved like that. */
const unfinished = (row: Row) => (given(row) > 0 && !complete(row)) || (given(row) === 0 && row.comment.trim() !== '')
const isChanged = (row: Row) =>
  row.comment.trim() !== (row.student.comment ?? '') || points.value.some((point) => row.ratings[point.key] !== row.student.ratings?.[point.key])
const changed = computed(() => rows.value.filter(isChanged))
const unfinishedCount = computed(() => rows.value.filter(unfinished).length)
const rated = computed(() => rows.value.filter(complete).length)

function rate(row: Row, key: string, value: number | undefined): void {
  const next = { ...row.ratings }
  if (value) next[key] = value
  else delete next[key]
  row.ratings = next
}
const list = ref<HTMLElement | null>(null)
function focusNext(rowIndex: number, pointIndex: number): void {
  list.value?.querySelectorAll<HTMLElement>('[data-rating]')[rowIndex * points.value.length + pointIndex + 1]?.focus()
}
function clear(row: Row): void {
  row.ratings = {}
  row.comment = ''
}

function leaveUnsaved(): Promise<boolean> {
  return confirm({ title: 'Leave without saving?', description: 'The ratings you gave are not saved yet.', confirmLabel: 'Leave', cancelLabel: 'Keep rating', danger: true })
}
onBeforeRouteLeave(async () => (changed.value.length ? leaveUnsaved() : true))
async function change(patch: Record<string, string | undefined>): Promise<void> {
  if (changed.value.length && !(await leaveUnsaved())) return
  const next = { ...route.query, ...patch }
  for (const key of Object.keys(next)) if (!next[key]) delete next[key]
  await router.replace({ query: next })
}

async function save(): Promise<void> {
  if (!query.value) return
  saving.value = true
  try {
    take(await saveStudentReviews(query.value, changed.value.map((row) => ({
      student_id: row.student.id,
      ratings: complete(row) ? row.ratings : null,
      comment: row.comment.trim() || null,
    }))))
    toast.success(`The reviews for ${monthName.value} are saved.`)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}

const ALL = 'all'
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const sectionOptions = computed(() => [
  { value: ALL, label: 'All sections' },
  ...(classes.value.find((item) => item.id === classId.value)?.sections ?? []).map((section) => ({ value: String(section.id), label: section.name })),
])
const monthName = computed(() => dayjs(`${month.value}-01`).format('MMMM YYYY'))
const status = computed(() => {
  if (unfinishedCount.value) return `${unfinishedCount.value} ${unfinishedCount.value === 1 ? 'student is' : 'students are'} only partly rated`
  return `${rated.value} of ${rows.value.length} rated${changed.value.length ? ' · not saved' : ''}`
})
</script>

<template>
  <div>
    <PageHeader title="Student reviews" description="Rate each student once a month, from 1 (poor) to 5 (excellent). The performance reports use these ratings." />

    <div class="grid gap-4">
      <div class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1.5">
          <Label for="review-month">Month</Label>
          <MonthInput id="review-month" :model-value="month" :min="session?.start?.slice(0, 7)" :max="latest" class="w-48" @update:model-value="(value) => value && change({ month: value })" />
        </div>
        <div class="grid gap-1.5">
          <Label for="review-class">Class</Label>
          <Select id="review-class" :model-value="classId !== undefined ? String(classId) : undefined" :options="classOptions" placeholder="Choose a class" class="w-44" @update:model-value="(value) => change({ class: value, section: undefined })" />
        </div>
        <div class="grid gap-1.5">
          <Label for="review-section">Section</Label>
          <Select id="review-section" :model-value="sectionId !== undefined ? String(sectionId) : ALL" :options="sectionOptions" :disabled="classId === undefined" class="w-40" @update:model-value="(value) => change({ section: value === ALL ? undefined : value })" />
        </div>
      </div>

      <Card v-if="!query"><EmptyState :icon="Users" title="Choose a class" description="Pick the class (and section, if you like) to rate its students." /></Card>

      <div v-else-if="loading && !rows.length" class="grid gap-2" aria-busy="true"><Skeleton v-for="n in 5" :key="n" class="h-24 rounded-lg" /></div>

      <Card v-else-if="error">
        <EmptyState :icon="error.status === 422 ? CalendarRange : TriangleAlert" :title="error.status === 422 ? 'This month cannot be rated' : 'The list could not be loaded'" :description="error.message">
          <Button v-if="error.status !== 422" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        </EmptyState>
      </Card>

      <Card v-else-if="!rows.length"><EmptyState :icon="Users" title="No students on this list" description="No student was in this class in this month." /></Card>

      <template v-else>
        <p class="hidden text-sm text-muted-foreground lg:block">Tip: with a rating selected, type 1 to 5 and the next one is selected for you.</p>
        <Card>
          <ul ref="list" class="divide-y" :aria-busy="loading || undefined">
            <li v-for="(row, rowIndex) in rows" :key="row.student.id" class="grid gap-3 px-4 py-4">
              <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex w-full min-w-0 items-center gap-3 xl:w-52">
                  <StudentAvatar :name="row.student.name" :photo-url="row.student.photo_url" />
                  <div class="min-w-0">
                    <p class="truncate font-medium">{{ row.student.name }}</p>
                    <p v-if="row.student.gr_no" class="truncate text-xs text-muted-foreground">{{ row.student.gr_no }}</p>
                  </div>
                </div>
                <div v-for="(point, pointIndex) in points" :key="point.key" class="flex w-full items-center justify-between gap-1 sm:w-auto sm:flex-col sm:items-start">
                  <span class="text-xs text-muted-foreground" aria-hidden="true">{{ point.label }}</span>
                  <RatingInput
                    :label="`${point.label}, ${row.student.name}`"
                    :model-value="row.ratings[point.key]"
                    @update:model-value="(value) => rate(row, point.key, value)"
                    @typed="focusNext(rowIndex, pointIndex)"
                  />
                </div>
              </div>
              <div class="flex items-center gap-2">
                <Input v-model="row.comment" maxlength="500" placeholder="Comment (optional)" :aria-label="`Comment on ${row.student.name}`" class="flex-1" />
                <Button v-if="given(row) || row.comment" variant="ghost" size="sm" :aria-label="`Clear ${row.student.name}'s review`" @click="clear(row)">Clear</Button>
              </div>
              <p v-if="unfinished(row)" class="text-xs text-warning">{{ given(row) ? 'Rate every point to save this review.' : 'Add the ratings to keep the comment.' }}</p>
            </li>
          </ul>
        </Card>

        <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8">
          <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
            <p class="mr-auto text-sm text-muted-foreground" role="status">{{ status }}</p>
            <Button v-if="changed.length" variant="outline" @click="take(sheet)"><RotateCcw aria-hidden="true" />Undo changes</Button>
            <Button :disabled="!changed.length || unfinishedCount > 0" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save reviews</Button>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>
