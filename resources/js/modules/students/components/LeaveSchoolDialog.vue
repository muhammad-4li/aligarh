<script setup lang="ts">
import { LogOut } from '@lucide/vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Dialog, Textarea } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { recordLeaving } from '../api'
import type { StudentProfile } from '../types'

const props = defineProps<{ student: StudentProfile }>()
const emit = defineEmits<{ saved: [student: StudentProfile] }>()
const open = defineModel<boolean>('open', { default: false })

const today = dayjs().format('YYYY-MM-DD')

const schema = z.object({
  date_of_leaving: z
    .string({ error: 'Choose the date the student left.' })
    .min(1, 'Choose the date the student left.')
    .refine((date) => date <= today, 'The leaving date cannot be in the future.')
    .refine((date) => !props.student.date_of_admission || date >= props.student.date_of_admission, 'The leaving date cannot be before the admission date.'),
  cause_of_leaving: z.string().max(1024).nullable(),
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: { date_of_leaving: today, cause_of_leaving: null } }, async (values) => {
  const updated = await recordLeaving(props.student.id, values)
  toast.success(`${props.student.name} is recorded as having left the school.`)
  open.value = false
  emit('saved', updated)
})
const [date, dateAttrs] = form.defineField('date_of_leaving')
const [cause, causeAttrs] = form.defineField('cause_of_leaving')
</script>

<template>
  <Dialog v-model:open="open" :title="`Record that ${student.name} left`" description="Use this when a student stops studying at the school.">
    <form id="leave-form" class="grid gap-4" novalidate @submit="submit">
      <Alert tone="warning" title="This cannot be undone here">
        <p>The student stops counting as studying from this date. If they come back later, admit them again.</p>
      </Alert>
      <FormField v-slot="field" label="Date of leaving" required :error="form.errors.value.date_of_leaving">
        <DateInput v-model="date" v-bind="{ ...field, ...dateAttrs }" :min="student.date_of_admission ?? undefined" :max="today" />
      </FormField>
      <FormField v-slot="field" label="Reason" hint="Optional, e.g. moved to another city" :error="form.errors.value.cause_of_leaving">
        <Textarea v-model="cause" v-bind="{ ...field, ...causeAttrs }" rows="3" maxlength="1024" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="leave-form" variant="danger" :loading="submitting"><LogOut v-if="!submitting" aria-hidden="true" />Record leaving</Button>
    </template>
  </Dialog>
</template>
