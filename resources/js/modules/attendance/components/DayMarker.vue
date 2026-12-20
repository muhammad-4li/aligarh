<script setup lang="ts">
import { CalendarOff, CheckCheck, RefreshCw, RotateCcw, Save, TriangleAlert, Users } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import { Badge, Button, Card, Skeleton, Tooltip } from '@/components/ui'
import { cn } from '@/lib/cn'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { getSheet, saveSheet } from '../api'
import type { AttendanceKindConfig } from '../kinds'
import type { AttendancePerson, Mark, SheetQuery } from '../types'

/**
 * One day's attendance: everyone on the list with Present / Absent (and Leave when they have one).
 * Tapping the chosen mark again clears it. Nothing is saved until "Save attendance".
 */
const props = defineProps<{ config: AttendanceKindConfig; query: SheetQuery | null; canSave: boolean }>()
const dirty = defineModel<boolean>('dirty', { default: false })
const auth = useAuthStore()

const people = ref<AttendancePerson[]>([])
const marks = ref<Record<number, Mark | null>>({})
const loading = ref(false)
const saving = ref(false)
const error = ref<ApiError | null>(null)

const changed = computed(() => people.value.filter((person) => (marks.value[person.id] ?? null) !== person.status))
watch(changed, (list) => (dirty.value = list.length > 0), { immediate: true })

const counts = computed(() => {
  const result = { present: 0, absent: 0, leave: 0, none: 0 }
  for (const person of people.value) result[marks.value[person.id] ?? 'none']++
  return result
})

function take(list: AttendancePerson[]): void {
  people.value = list
  marks.value = Object.fromEntries(list.map((person) => [person.id, person.status]))
}

let request = 0
async function load(): Promise<void> {
  const query = props.query
  if (!query) return take([])
  const mine = ++request
  loading.value = true
  error.value = null
  try {
    const sheet = await getSheet(props.config.kind, query)
    if (mine === request) take(sheet.people)
  } catch (failure) {
    if (mine === request) {
      error.value = toApiError(failure)
      take([])
    }
  } finally {
    if (mine === request) loading.value = false
  }
}
watch(() => JSON.stringify(props.query), load, { immediate: true })

function set(person: AttendancePerson, mark: Mark): void {
  marks.value = { ...marks.value, [person.id]: marks.value[person.id] === mark ? null : mark }
}
/** Everyone present, except people on leave, who get "Leave". */
function markAllPresent(): void {
  marks.value = Object.fromEntries(people.value.map((person) => [person.id, person.leave ? 'leave' : 'present']))
}
function undo(): void {
  take(people.value)
}

async function save(): Promise<void> {
  if (!props.query || !changed.value.length) return
  saving.value = true
  try {
    const sheet = await saveSheet(props.config.kind, props.query, changed.value.map((person) => ({ id: person.id, status: marks.value[person.id] ?? null })))
    take(sheet.people)
    toast.success(`Attendance for ${formatDate(props.query.date, 'ddd D MMM')} is saved.`)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}

const options: Array<{ mark: Mark; label: string; short: string; active: string }> = [
  { mark: 'present', label: 'Present', short: 'P', active: 'border-success bg-success text-success-foreground' },
  { mark: 'absent', label: 'Absent', short: 'A', active: 'border-danger bg-danger text-danger-foreground' },
  { mark: 'leave', label: 'Leave', short: 'L', active: 'border-warning bg-warning text-warning-foreground' },
]
function leaveLine(person: AttendancePerson): string {
  const leave = person.leave!
  const dates = leave.from_date === leave.to_date ? formatDate(leave.from_date) : `${formatDate(leave.from_date, 'D MMM')} to ${formatDate(leave.to_date)}`
  return leave.remarks ? `${dates}: ${leave.remarks}` : dates
}
const everyoneMarked = computed(() => people.value.length > 0 && counts.value.none === 0)
</script>

<template>
  <div class="grid gap-4">
    <Card v-if="!query">
      <EmptyState :icon="Users" title="Choose a class" description="Pick the class (and section, if you like) to see its students." />
    </Card>

    <div v-else-if="loading && !people.length" class="grid gap-2" aria-busy="true">
      <Skeleton v-for="n in 6" :key="n" class="h-14 rounded-lg" />
    </div>

    <Card v-else-if="error">
      <EmptyState :icon="error.status === 422 ? CalendarOff : TriangleAlert" :title="error.status === 422 ? 'No attendance for this day' : 'The list could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 422" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="!people.length">
      <EmptyState :icon="Users" :title="`No ${config.one}s on this list`" :description="config.byClass ? 'No student was studying in this class on that day.' : `Add ${config.one}s first, then take their attendance here.`" />
    </Card>

    <template v-else>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground" role="status">
          <span class="font-medium text-success">{{ counts.present }} present</span> ·
          <span class="font-medium text-danger">{{ counts.absent }} absent</span>
          <template v-if="counts.leave"> · <span class="font-medium text-warning">{{ counts.leave }} on leave</span></template>
          <template v-if="counts.none"> · {{ counts.none }} not marked</template>
        </p>
        <Button v-if="canSave && !everyoneMarked" variant="outline" size="sm" @click="markAllPresent"><CheckCheck aria-hidden="true" />Mark everyone present</Button>
      </div>

      <Card>
        <ul class="divide-y" :aria-busy="loading || undefined">
          <li v-for="person in people" :key="person.id" class="flex flex-wrap items-center gap-3 px-4 py-3 sm:flex-nowrap">
            <StudentAvatar :name="person.name" :photo-url="person.photo_url" />
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium">{{ person.name }}</p>
              <p class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                <span v-if="person.detail">{{ person.detail }}</span>
                <Tooltip v-if="person.leave" :text="leaveLine(person)">
                  <Badge tone="warning" tabindex="0">On leave</Badge>
                </Tooltip>
              </p>
            </div>
            <div role="radiogroup" :aria-label="`Attendance for ${person.name}`" class="flex w-full gap-1.5 sm:w-auto">
              <template v-for="option in options" :key="option.mark">
                <button
                  v-if="option.mark !== 'leave' || person.leave || marks[person.id] === 'leave'"
                  type="button"
                  role="radio"
                  :aria-checked="marks[person.id] === option.mark"
                  :disabled="!canSave"
                  :class="cn(
                    'h-9 flex-1 rounded-md border px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:cursor-not-allowed sm:flex-none',
                    marks[person.id] === option.mark ? option.active : 'bg-background text-muted-foreground hover:bg-muted',
                  )"
                  @click="set(person, option.mark)"
                >
                  {{ option.label }}
                </button>
              </template>
            </div>
          </li>
        </ul>
      </Card>

      <p v-if="auth.can('attendance-leave.index') && counts.leave" class="text-sm text-muted-foreground">
        Leave is added on the <RouterLink :to="{ name: 'attendance-leave' }" class="font-medium text-primary hover:underline">Leave</RouterLink> page.
      </p>

      <div v-if="canSave" class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8 print:hidden">
        <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p class="mr-auto text-sm text-muted-foreground" role="status">
            {{ changed.length ? `${changed.length} ${changed.length === 1 ? 'change' : 'changes'} not saved` : 'All saved' }}
          </p>
          <Button v-if="changed.length" variant="outline" @click="undo"><RotateCcw aria-hidden="true" />Undo changes</Button>
          <Button :disabled="!changed.length" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save attendance</Button>
        </div>
      </div>
    </template>
  </div>
</template>
