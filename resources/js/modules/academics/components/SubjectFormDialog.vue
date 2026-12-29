<script setup lang="ts">
import { Plus, Save, Trash2 } from '@lucide/vue'
import { useFieldArray } from 'vee-validate'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import NumberInput from '@/components/app/NumberInput.vue'
import { Button, Dialog, Input, Select, Switch, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import type { ClassOption } from '@/lib/lookups/classes'
import { saveSubject } from '../api'
import type { Subject } from '../types'
import TeacherSelect from './TeacherSelect.vue'

/** Add a subject to a class, or change one when `subject` is given. */
const props = defineProps<{ classes: ClassOption[]; classId?: number | null; subject?: Subject | null }>()
const emit = defineEmits<{ saved: [subject: Subject] }>()
const open = defineModel<boolean>('open', { default: false })

const part = z.object({
  name: z.string({ error: 'Name this part, e.g. Theory.' }).trim().min(1, 'Name this part, e.g. Theory.').max(64),
  marks: z.string({ error: 'Enter the marks.' }).regex(/^[1-9]\d*$/, 'Enter the marks, e.g. 75.').transform(Number),
})
const schema = z.object({
  class_id: z.number({ error: 'Choose the class.' }),
  name: z.string({ error: 'Enter the subject name.' }).trim().min(1, 'Enter the subject name.').max(64),
  book: z.string({ error: 'Enter the book used, or "None".' }).trim().min(1, 'Enter the book used, or "None".').max(2000),
  teacher_id: z.number().nullable(),
  examinable: z.boolean(),
  mark_parts: z.array(part).max(10),
})

type PartRow = { name: string; marks: string | null }
const valuesFrom = () => ({
  class_id: props.subject?.class_id ?? props.classId ?? undefined,
  name: props.subject?.name ?? '',
  book: props.subject?.book ?? '',
  teacher_id: props.subject?.teacher?.id ?? null,
  examinable: props.subject?.examinable ?? true,
  mark_parts: (props.subject?.mark_parts ?? []).map((item) => ({ name: item.name, marks: String(item.marks) })) as PartRow[],
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom() as never }, async (values) => {
  const saved = await saveSubject(props.subject?.id ?? null, { ...values, mark_parts: values.examinable ? values.mark_parts : [] })
  toast.success(props.subject ? `${saved.name} is saved.` : `${saved.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom() as never }))

const classOptions = computed(() => props.classes.map((item) => ({ value: item.id, label: item.name })))
const errors = form.errors
const errorAt = (path: string): string | undefined => (errors.value as Record<string, string | undefined>)[path]
const [classId] = form.defineField('class_id')
const [name, nameAttrs] = form.defineField('name')
const [book, bookAttrs] = form.defineField('book')
const [teacher] = form.defineField('teacher_id')
const [examinable] = form.defineField('examinable')
const { fields: parts, push, remove } = useFieldArray<PartRow>('mark_parts')
const total = computed(() => (form.values.mark_parts as PartRow[] | undefined ?? []).reduce((sum, item) => sum + (Number(item.marks) || 0), 0))
</script>

<template>
  <Dialog v-model:open="open" size="lg" :title="subject ? `Edit ${subject.name}` : 'Add a subject'">
    <form id="subject-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Class" required :error="errors.class_id">
        <Select v-model="classId" v-bind="f" :options="classOptions" placeholder="Choose" :invalid="!!errors.class_id" />
      </FormField>
      <FormField v-slot="f" label="Subject" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" placeholder="e.g. Mathematics" />
      </FormField>
      <FormField v-slot="f" label="Book" required :error="errors.book" class="sm:col-span-2">
        <Textarea v-model="book" v-bind="{ ...f, ...bookAttrs }" rows="2" placeholder="e.g. Oxford New Countdown 1" />
      </FormField>
      <FormField v-slot="f" label="Subject teacher" :error="errors.teacher_id">
        <TeacherSelect v-model="teacher" v-bind="f" />
      </FormField>
      <label class="flex items-center gap-3 self-end pb-2 text-sm"><Switch v-model="examinable" />Has exams and results</label>

      <div v-if="examinable" class="grid gap-3 sm:col-span-2">
        <div class="flex items-center justify-between gap-2">
          <div>
            <h3 class="text-sm font-medium">Parts of the marks</h3>
            <p class="text-xs text-muted-foreground">Optional. For example Theory 75 and Practical 25. {{ parts.length ? `Total ${total}.` : '' }}</p>
          </div>
          <Button type="button" variant="outline" size="sm" :disabled="parts.length >= 10" @click="push({ name: '', marks: null })"><Plus aria-hidden="true" />Add a part</Button>
        </div>
        <div v-for="(row, index) in parts" :key="row.key" class="grid items-start gap-3 sm:grid-cols-[1fr_8rem_auto]">
          <FormField v-slot="f" :label="`Part ${index + 1}`" :error="errorAt(`mark_parts.${index}.name`)">
            <Input v-model="row.value.name" v-bind="f" placeholder="e.g. Theory" />
          </FormField>
          <FormField v-slot="f" label="Marks" :error="errorAt(`mark_parts.${index}.marks`)">
            <NumberInput v-model="row.value.marks" v-bind="f" maxlength="4" />
          </FormField>
          <Button type="button" variant="ghost" size="icon-sm" class="sm:mt-7" :aria-label="`Remove part ${index + 1}`" @click="remove(index)"><Trash2 aria-hidden="true" /></Button>
        </div>
      </div>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="subject-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ subject ? 'Save changes' : 'Add subject' }}</Button>
    </template>
  </Dialog>
</template>
