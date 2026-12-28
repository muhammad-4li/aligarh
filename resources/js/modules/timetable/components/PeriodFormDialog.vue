<script setup lang="ts">
import { Save, Trash2 } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, ChoiceGroup, Dialog, Input, Select } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { useServerForm } from '@/lib/form'
import TeacherSelect from '@/modules/academics/components/TeacherSelect.vue'
import { deletePeriod, savePeriod } from '../api'
import { DAYS, type Day, type IdName, type Period } from '../types'

/**
 * Add a period to a section's week, or change one. A new period starts when the day's last one ends
 * and lasts as long as it did (40 minutes if it is the first), so a day can be filled in quickly.
 */
const props = defineProps<{
  classId: number
  section: IdName
  subjects: Array<IdName & { teacher: IdName | null }>
  /** The section's periods, to suggest the next start time. */
  periods: Period[]
  period?: Period | null
  day?: Day
  canDelete?: boolean
}>()
const emit = defineEmits<{ saved: []; deleted: [] }>()
const open = defineModel<boolean>('open', { default: false })
const confirm = useConfirm()

const schema = z
  .object({
    day: z.enum(DAYS, { error: 'Choose the day.' }),
    from_time: z.string({ error: 'Enter the start time.' }).regex(/^\d{2}:\d{2}$/, 'Enter the start time.'),
    to_time: z.string({ error: 'Enter the end time.' }).regex(/^\d{2}:\d{2}$/, 'Enter the end time.'),
    subject_id: z.number({ error: 'Choose the subject.' }),
    teacher_id: z.number().nullable(),
  })
  .refine((values) => values.to_time > values.from_time, {
    path: ['to_time'],
    message: 'The period must end after it starts.',
    when: ({ value }) => {
      const times = value as { from_time?: unknown; to_time?: unknown }
      return typeof times.from_time === 'string' && /^\d{2}:\d{2}$/.test(times.from_time) && typeof times.to_time === 'string' && /^\d{2}:\d{2}$/.test(times.to_time)
    },
  })

const minutes = (time: string) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5))
const asTime = (total: number) => `${String(Math.floor(total / 60) % 24).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`

function valuesFrom() {
  if (props.period) {
    return {
      day: props.period.day, from_time: props.period.from_time ?? '', to_time: props.period.to_time ?? '',
      subject_id: props.period.subject.id, teacher_id: props.period.teacher?.id ?? null,
    }
  }
  const day = props.day ?? 'Monday'
  const last = props.periods.filter((item) => item.day === day && item.to_time).at(-1)
  const start = last?.to_time ?? '08:00'
  const length = last?.from_time && last.to_time ? minutes(last.to_time) - minutes(last.from_time) : 40
  return { day, from_time: start, to_time: asTime(minutes(start) + (length > 0 ? length : 40)), subject_id: undefined, teacher_id: null }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom() as never }, async (values) => {
  await savePeriod(props.period?.id ?? null, { ...values, class_id: props.classId, section_id: props.section.id })
  const subject = props.subjects.find((item) => item.id === values.subject_id)?.name ?? 'The period'
  toast.success(props.period ? 'The period is saved.' : `${subject} is added on ${values.day}.`)
  open.value = false
  emit('saved')
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom() as never }))

const errors = form.errors
const [day] = form.defineField('day')
const [from, fromAttrs] = form.defineField('from_time')
const [to, toAttrs] = form.defineField('to_time')
const [subjectId] = form.defineField('subject_id')
const [teacherId] = form.defineField('teacher_id')

/** Picking a subject fills in its usual teacher when no teacher is chosen yet. */
function chooseSubject(id: number | undefined): void {
  subjectId.value = id as never
  const usual = props.subjects.find((item) => item.id === id)?.teacher
  if (usual && !teacherId.value) teacherId.value = usual.id
}

const dayOptions = DAYS.map((value) => ({ value, label: value.slice(0, 3) }))
const subjectOptions = computed(() => props.subjects.map((item) => ({ value: item.id, label: item.name })))

async function remove(): Promise<void> {
  if (!props.period) return
  const yes = await confirm({
    title: `Remove ${props.period.subject.name} on ${props.period.day}?`,
    description: 'The period is taken off this section\'s timetable.',
    confirmLabel: 'Remove period',
    danger: true,
  })
  if (!yes) return
  try {
    await deletePeriod(props.period.id)
    toast.success('The period is removed.')
    open.value = false
    emit('deleted')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
</script>

<template>
  <Dialog v-model:open="open" :title="period ? `Change ${period.subject.name}` : 'Add a period'" :description="`Section ${section.name}`">
    <form id="period-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Day" required :error="errors.day" class="sm:col-span-2">
        <ChoiceGroup v-model="day" v-bind="f" :options="dayOptions" />
      </FormField>
      <FormField v-slot="f" label="Starts" required :error="errors.from_time">
        <Input v-model="from" v-bind="{ ...f, ...fromAttrs }" type="time" />
      </FormField>
      <FormField v-slot="f" label="Ends" required :error="errors.to_time">
        <Input v-model="to" v-bind="{ ...f, ...toAttrs }" type="time" />
      </FormField>
      <FormField v-slot="f" label="Subject" required :error="errors.subject_id" :hint="subjects.length ? undefined : 'This class has no subjects yet. Add them on the Subjects page.'">
        <Select v-bind="f" :model-value="subjectId" :options="subjectOptions" placeholder="Choose" :invalid="!!errors.subject_id" @update:model-value="chooseSubject" />
      </FormField>
      <FormField v-slot="f" label="Teacher" :error="errors.teacher_id">
        <TeacherSelect v-model="teacherId" v-bind="f" />
      </FormField>
    </form>
    <template #footer>
      <Button v-if="period && canDelete" variant="ghost" class="mr-auto text-danger" @click="remove"><Trash2 aria-hidden="true" />Remove</Button>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="period-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ period ? 'Save changes' : 'Add period' }}</Button>
    </template>
  </Dialog>
</template>
