<script setup lang="ts">
import { Pencil, RefreshCw, Save, Trash2 } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Dialog, Skeleton, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { deleteStaffAppraisal, getStaffAppraisals, saveStaffAppraisal } from '../api'
import type { StaffAppraisal, StaffAppraisals, StaffKind } from '../types'
import RatingInput from './RatingInput.vue'

/** Appraise a teacher or an employee, and change or remove the appraisals of this session. */
const props = defineProps<{ kind: StaffKind; personId: number; name: string }>()
const emit = defineEmits<{ changed: [] }>()
const open = defineModel<boolean>('open', { default: false })
const confirm = useConfirm()

const sheet = ref<StaffAppraisals | null>(null)
const loadError = ref<ApiError | null>(null)
const editing = ref<StaffAppraisal | null>(null)
const date = ref('')
const ratings = ref<Record<string, number | undefined>>({})
const comment = ref('')
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function start(appraisal: StaffAppraisal | null): void {
  editing.value = appraisal
  date.value = appraisal?.date ?? dayjs().format('YYYY-MM-DD')
  ratings.value = { ...appraisal?.ratings }
  comment.value = appraisal?.comment ?? ''
  errors.value = {}
}
async function load(): Promise<void> {
  loadError.value = null
  try {
    sheet.value = await getStaffAppraisals(props.kind, props.personId)
  } catch (failure) {
    loadError.value = toApiError(failure)
  }
}
watch(open, (isOpen) => {
  if (!isOpen) return
  sheet.value = null
  start(null)
  void load()
}, { immediate: true })

const rated = computed(() => (sheet.value?.points ?? []).filter((point) => ratings.value[point.key]).length)
const complete = computed(() => !!sheet.value && rated.value === sheet.value.points.length && !!date.value)
/** After a number is typed, go to the next rating. */
function next(index: number): void {
  document.querySelectorAll<HTMLElement>('#appraisal-form [data-rating]')[index + 1]?.focus()
}

async function save(): Promise<void> {
  if (!complete.value || saving.value) return
  saving.value = true
  errors.value = {}
  try {
    await saveStaffAppraisal(props.kind, props.personId, editing.value?.id ?? null, { date: date.value, ratings: ratings.value as Record<string, number>, comment: comment.value.trim() || null })
    toast.success(editing.value ? 'The appraisal is changed.' : `The appraisal of ${props.name} is saved.`)
    open.value = false
    emit('changed')
  } catch (failure) {
    const error = toApiError(failure)
    errors.value = error.fields
    toast.error(error.message)
  } finally {
    saving.value = false
  }
}
async function remove(appraisal: StaffAppraisal): Promise<void> {
  if (!(await confirm({ title: 'Remove this appraisal?', description: `The appraisal of ${props.name} from ${formatDate(appraisal.date)} is deleted for good.`, confirmLabel: 'Remove', danger: true }))) return
  try {
    await deleteStaffAppraisal(appraisal.id)
    toast.success('The appraisal is removed.')
    if (editing.value?.id === appraisal.id) start(null)
    await load()
    emit('changed')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
</script>

<template>
  <Dialog v-model:open="open" :title="editing ? `Change the appraisal of ${name}` : `Appraise ${name}`" :description="sheet?.own ? undefined : 'Rate every point from 1 (poor) to 5 (excellent). Click a star or type the number.'">
    <div v-if="loadError" class="grid justify-items-start gap-3">
      <Alert tone="danger" title="The appraisals could not be loaded">{{ loadError.message }}</Alert>
      <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
    </div>
    <Skeleton v-else-if="!sheet" class="h-64 rounded-lg" aria-busy="true" />
    <template v-else>
      <Alert v-if="sheet.own" title="This is you">You cannot appraise yourself. Ask someone else to do it.</Alert>
      <form v-else id="appraisal-form" class="grid gap-4" novalidate @submit.prevent="save">
        <FormField v-slot="f" label="Date" required :error="errors.date" class="max-w-56"><DateInput v-model="date" v-bind="f" /></FormField>
        <div class="divide-y rounded-lg border">
          <div v-for="(point, index) in sheet.points" :key="point.key" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-2.5">
            <span class="text-sm font-medium">{{ point.label }}</span>
            <RatingInput v-model="ratings[point.key]" :label="point.label" @typed="next(index)" />
            <p v-if="errors[`ratings.${point.key}`]" class="basis-full text-xs text-danger" role="alert">{{ errors[`ratings.${point.key}`] }}</p>
          </div>
        </div>
        <FormField v-slot="f" label="Comment" :error="errors.comment" hint="Shown on the report. What goes well, and what to work on."><Textarea v-model="comment" v-bind="f" rows="3" maxlength="1000" /></FormField>
      </form>
      <section v-if="sheet.appraisals.length">
        <h3 class="text-sm font-semibold">Appraisals this session</h3>
        <ul class="mt-2 divide-y text-sm">
          <li v-for="appraisal in sheet.appraisals" :key="appraisal.id" class="flex items-center gap-3 py-2">
            <span class="min-w-0 flex-1">{{ formatDate(appraisal.date) }}<span class="text-muted-foreground"> · {{ appraisal.average.toFixed(1) }} of 5<template v-if="appraisal.by"> · by {{ appraisal.by }}</template></span></span>
            <template v-if="!sheet.own">
              <Button variant="ghost" size="icon" :aria-label="`Change the appraisal of ${formatDate(appraisal.date)}`" @click="start(appraisal)"><Pencil aria-hidden="true" /></Button>
              <Button variant="ghost" size="icon" :aria-label="`Remove the appraisal of ${formatDate(appraisal.date)}`" @click="remove(appraisal)"><Trash2 aria-hidden="true" /></Button>
            </template>
          </li>
        </ul>
      </section>
    </template>
    <template #footer>
      <Button v-if="editing" variant="ghost" class="sm:mr-auto" @click="start(null)">Add a new one instead</Button>
      <Button variant="outline" @click="open = false">{{ sheet?.own ? 'Close' : 'Cancel' }}</Button>
      <Button v-if="sheet && !sheet.own" type="submit" form="appraisal-form" :loading="saving" :disabled="!complete"><Save v-if="!saving" aria-hidden="true" />{{ editing ? 'Save changes' : 'Save appraisal' }}</Button>
    </template>
  </Dialog>
</template>
