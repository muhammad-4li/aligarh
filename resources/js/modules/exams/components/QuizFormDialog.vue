<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Select } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { useClassOptions } from '@/lib/lookups/classes'
import TeacherSelect from '@/modules/academics/components/TeacherSelect.vue'
import { saveQuiz } from '../api'
import type { Quiz } from '../types'

/** Add a quiz for a class (or one section), or change one. */
const props = defineProps<{ quiz?: Quiz | null }>()
const emit = defineEmits<{ saved: [quiz: Quiz] }>()
const open = defineModel<boolean>('open', { default: false })
const { classes } = useClassOptions()

const schema = z.object({
  title: z.string({ error: 'Enter a title, e.g. Tables 2 to 5.' }).trim().min(1, 'Enter a title, e.g. Tables 2 to 5.').max(255),
  date: z.string({ error: 'Enter the date.' }).min(1, 'Enter the date.'),
  class_id: z.number({ error: 'Choose the class.' }),
  section_id: z.number().nullable(),
  teacher_id: z.number().nullable(),
  total_marks: z.coerce.number({ error: 'Enter the total marks.' }).positive('The quiz needs some marks.').max(200, 'A quiz can be out of 200 at most.'),
})

function valuesFrom(quiz?: Quiz | null) {
  return {
    title: quiz?.title ?? '',
    date: quiz?.date ?? dayjs().format('YYYY-MM-DD'),
    class_id: quiz?.class?.id,
    section_id: quiz?.section?.id ?? null,
    teacher_id: quiz?.teacher?.id ?? null,
    total_marks: quiz ? String(quiz.total_marks) : '',
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.quiz) as never }, async (values) => {
  const saved = await saveQuiz(props.quiz?.id ?? null, values)
  toast.success(props.quiz ? 'The quiz is saved.' : `${saved.title} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.quiz) as never }))

const errors = form.errors
const [title, titleAttrs] = form.defineField('title')
const [date, dateAttrs] = form.defineField('date')
const [classId] = form.defineField('class_id')
const [sectionId] = form.defineField('section_id')
const [teacherId] = form.defineField('teacher_id')
const [total, totalAttrs] = form.defineField('total_marks')
const totalText = computed({
  get: () => (total.value as string | number | undefined) ?? '',
  set: (value: string | number) => (total.value = value as never),
})

const WHOLE = 0
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const sectionOptions = computed(() => [
  { value: WHOLE, label: 'Whole class' },
  ...(classes.value.find((item) => item.id === classId.value)?.sections ?? []).map((item) => ({ value: item.id, label: item.name })),
])
const section = computed({
  get: () => sectionId.value ?? WHOLE,
  set: (value: number | undefined) => (sectionId.value = value ? value : null),
})
function chooseClass(id: number | undefined): void {
  classId.value = id as never
  sectionId.value = null
}
const classLocked = computed(() => !!props.quiz?.marked)
</script>

<template>
  <Dialog v-model:open="open" :title="quiz ? `Edit ${quiz.title}` : 'Add a quiz'">
    <form id="quiz-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Title" required :error="errors.title" class="sm:col-span-2">
        <Input v-model="title" v-bind="{ ...f, ...titleAttrs }" placeholder="e.g. Tables 2 to 5" />
      </FormField>
      <FormField v-slot="f" label="Class" required :error="errors.class_id" :hint="classLocked ? 'Marks are entered, so the class stays.' : undefined">
        <Select v-bind="f" :model-value="classId" :options="classOptions" placeholder="Choose" :disabled="classLocked" :invalid="!!errors.class_id" @update:model-value="chooseClass" />
      </FormField>
      <FormField v-slot="f" label="Section" :error="errors.section_id">
        <Select v-model="section" v-bind="f" :options="sectionOptions" :disabled="!classId" />
      </FormField>
      <FormField v-slot="f" label="Date" required :error="errors.date">
        <DateInput v-model="date" v-bind="{ ...f, ...dateAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Out of" required :error="errors.total_marks">
        <Input v-model="totalText" v-bind="{ ...f, ...totalAttrs }" type="number" inputmode="decimal" min="1" max="200" step="0.5" class="text-right" />
      </FormField>
      <FormField v-slot="f" label="Teacher" :error="errors.teacher_id" class="sm:col-span-2">
        <TeacherSelect v-model="teacherId" v-bind="f" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="quiz-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ quiz ? 'Save changes' : 'Add quiz' }}</Button>
    </template>
  </Dialog>
</template>
