<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Select, Switch, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveExam } from '../api'
import type { Exam, IdName } from '../types'

/** Add an exam to the session, or change one. */
const props = defineProps<{ exam?: Exam | null; kinds: IdName[]; usedKinds: number[] }>()
const emit = defineEmits<{ saved: [exam: Exam] }>()
const open = defineModel<boolean>('open', { default: false })

const schema = z
  .object({
    kind_id: z.number({ error: 'Choose the kind of exam.' }),
    name: z.string({ error: 'Enter the name, e.g. First Term Exam.' }).trim().min(1, 'Enter the name, e.g. First Term Exam.').max(255),
    description: z.string().trim().max(1024).transform((value) => value || null).nullable(),
    start_date: z.string({ error: 'Enter the first day.' }).min(1, 'Enter the first day.'),
    end_date: z.string({ error: 'Enter the last day.' }).min(1, 'Enter the last day.'),
    active: z.boolean(),
  })
  .refine((values) => values.end_date >= values.start_date, {
    path: ['end_date'],
    message: 'The exam cannot end before it starts.',
    when: ({ value }) => {
      const dates = value as { start_date?: unknown; end_date?: unknown }
      return !!dates.start_date && !!dates.end_date && typeof dates.start_date === 'string' && typeof dates.end_date === 'string'
    },
  })

function valuesFrom(exam?: Exam | null) {
  const free = props.kinds.find((kind) => !props.usedKinds.includes(kind.id))
  return {
    kind_id: exam?.kind.id ?? free?.id,
    name: exam?.name ?? '',
    description: exam?.description ?? '',
    start_date: exam?.start_date ?? '',
    end_date: exam?.end_date ?? '',
    active: exam?.active ?? true,
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.exam) as never }, async (values) => {
  const saved = await saveExam(props.exam?.id ?? null, values)
  toast.success(props.exam ? `${saved.name} is saved.` : `${saved.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.exam) as never }))

const errors = form.errors
const [kind] = form.defineField('kind_id')
const [name, nameAttrs] = form.defineField('name')
const [description, descriptionAttrs] = form.defineField('description')
const [start, startAttrs] = form.defineField('start_date')
const [end, endAttrs] = form.defineField('end_date')
const [active] = form.defineField('active')

const kindOptions = computed(() =>
  props.kinds.map((item) => ({ value: item.id, label: item.name, disabled: item.id !== props.exam?.kind.id && props.usedKinds.includes(item.id) })),
)
</script>

<template>
  <Dialog v-model:open="open" :title="exam ? `Edit ${exam.name}` : 'Add an exam'" :description="exam ? undefined : 'A session has one exam of each kind.'">
    <form id="exam-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Name" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" placeholder="e.g. First Term Exam" />
      </FormField>
      <FormField v-slot="f" label="Kind" required :error="errors.kind_id">
        <Select v-model="kind" v-bind="f" :options="kindOptions" placeholder="Choose" :invalid="!!errors.kind_id" />
      </FormField>
      <FormField v-slot="f" label="First day" required :error="errors.start_date">
        <DateInput v-model="start" v-bind="{ ...f, ...startAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Last day" required :error="errors.end_date">
        <DateInput v-model="end" v-bind="{ ...f, ...endAttrs }" :min="start ?? undefined" />
      </FormField>
      <FormField v-slot="f" label="Description" :error="errors.description" class="sm:col-span-2">
        <Textarea v-model="description" v-bind="{ ...f, ...descriptionAttrs }" rows="2" maxlength="1024" placeholder="e.g. Covers units 1 to 4" />
      </FormField>
      <label class="flex items-start gap-3 sm:col-span-2">
        <Switch v-model="active" class="mt-0.5" />
        <span class="text-sm">
          <span class="block font-medium">Active</span>
          <span class="block text-muted-foreground">Marks can be entered and reports printed only for an active exam.</span>
        </span>
      </label>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="exam-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ exam ? 'Save changes' : 'Add exam' }}</Button>
    </template>
  </Dialog>
</template>
