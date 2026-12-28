<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, ChoiceGroup, Combobox, Dialog, Input, Textarea } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useServerForm } from '@/lib/form'
import { listPeople, saveLeave } from '../api'
import { personTypes, type PersonType } from '../kinds'
import type { Leave, PersonOption } from '../types'

/** Add a leave for a student, teacher or employee, or change the dates and remarks of one. */
const props = defineProps<{ leave?: Leave | null }>()
const emit = defineEmits<{ saved: [leave: Leave] }>()
const open = defineModel<boolean>('open', { default: false })
const today = dayjs().format('YYYY-MM-DD')

const schema = z
  .object({
    type: z.enum(['student', 'teacher', 'employee'], { error: 'Choose who the leave is for.' }),
    person_id: z.number({ error: 'Choose the person.' }),
    from_date: z.string({ error: 'Enter the first day.' }).min(1, 'Enter the first day.'),
    to_date: z.string({ error: 'Enter the last day.' }).min(1, 'Enter the last day.'),
    remarks: z.string({ error: 'Enter the reason, e.g. Fever.' }).trim().min(1, 'Enter the reason, e.g. Fever.').max(2000),
  })
  .refine((values) => values.to_date >= values.from_date, {
    path: ['to_date'],
    message: 'The last day cannot be before the first day.',
    // Check the dates even while another field (such as the name) is still missing.
    when: ({ value }) => {
      const dates = value as { from_date?: unknown; to_date?: unknown }
      return typeof dates.from_date === 'string' && typeof dates.to_date === 'string' && dates.from_date !== '' && dates.to_date !== ''
    },
  })

function valuesFrom(leave?: Leave | null) {
  return {
    type: leave?.type ?? 'student',
    person_id: leave?.person.id,
    from_date: leave?.from_date ?? today,
    to_date: leave?.to_date ?? today,
    remarks: leave?.remarks ?? '',
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.leave) as never }, async (values) => {
  const saved = await saveLeave(props.leave?.id ?? null, values)
  toast.success(props.leave ? 'The leave is saved.' : `Leave for ${saved.person.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.leave) as never }))

const errors = form.errors
const [type] = form.defineField('type')
const [personId] = form.defineField('person_id')
const [from, fromAttrs] = form.defineField('from_date')
const [to, toAttrs] = form.defineField('to_date')
const [remarks, remarksAttrs] = form.defineField('remarks')

const people = ref<Record<string, PersonOption[]>>({})
const loadingPeople = ref(false)
async function loadPeople(kind: PersonType): Promise<void> {
  if (people.value[kind]) return
  loadingPeople.value = true
  try {
    people.value = { ...people.value, [kind]: await listPeople(kind) }
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    loadingPeople.value = false
  }
}
watch([open, type], ([isOpen, kind]) => {
  if (isOpen && !props.leave && kind) loadPeople(kind)
}, { immediate: true })
function chooseType(kind: PersonType | undefined): void {
  if (!kind) return
  type.value = kind
  personId.value = undefined as never
}

const personOptions = computed(() =>
  (people.value[type.value ?? 'student'] ?? []).map((person) => ({ value: person.id, label: person.detail ? `${person.name} (${person.detail})` : person.name })),
)
const days = computed(() => (from.value && to.value && to.value >= from.value ? dayjs(to.value).diff(dayjs(from.value), 'day') + 1 : null))
const typeOptions = personTypes.map((item) => ({ value: item.value, label: item.label }))
</script>

<template>
  <Dialog
    v-model:open="open"
    :title="leave ? `Edit the leave of ${leave.person.name}` : 'Add a leave'"
    :description="leave ? undefined : 'Attendance already taken in these days is marked as leave.'"
  >
    <form id="leave-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <template v-if="leave">
        <FormField v-slot="f" label="For" class="sm:col-span-2">
          <Input v-bind="f" :model-value="leave.person.detail ? `${leave.person.name} (${leave.person.detail})` : leave.person.name" disabled />
        </FormField>
      </template>
      <template v-else>
        <FormField v-slot="f" label="Leave for a" required :error="errors.type" class="sm:col-span-2">
          <ChoiceGroup v-bind="f" :model-value="type" :options="typeOptions" @update:model-value="chooseType" />
        </FormField>
        <FormField v-slot="f" label="Name" required :error="errors.person_id">
          <Combobox
            v-model="personId"
            v-bind="f"
            :options="personOptions"
            :placeholder="loadingPeople ? 'Loading…' : 'Type a name'"
            :disabled="loadingPeople"
            :invalid="!!errors.person_id"
          />
        </FormField>
      </template>
      <FormField v-slot="f" label="First day" required :error="errors.from_date">
        <DateInput v-model="from" v-bind="{ ...f, ...fromAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Last day" required :hint="days ? `${days} ${days === 1 ? 'day' : 'days'}` : undefined" :error="errors.to_date">
        <DateInput v-model="to" v-bind="{ ...f, ...toAttrs }" :min="from ?? undefined" />
      </FormField>
      <FormField v-slot="f" label="Reason" required :error="errors.remarks" class="sm:col-span-2">
        <Textarea v-model="remarks" v-bind="{ ...f, ...remarksAttrs }" rows="2" maxlength="2000" placeholder="e.g. Fever, family wedding" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="leave-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ leave ? 'Save changes' : 'Add leave' }}</Button>
    </template>
  </Dialog>
</template>
