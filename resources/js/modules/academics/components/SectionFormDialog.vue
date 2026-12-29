<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import NumberInput from '@/components/app/NumberInput.vue'
import { Button, Dialog, Input, Select } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveSection } from '../api'
import type { SchoolClass, SectionDetail } from '../types'
import TeacherSelect from './TeacherSelect.vue'

/** Add a section to a class, or change one when `section` is given. */
const props = defineProps<{ classes: SchoolClass[]; classId?: number | null; section?: SectionDetail | null }>()
const emit = defineEmits<{ saved: [section: SectionDetail] }>()
const open = defineModel<boolean>('open', { default: false })

const schema = z.object({
  class_id: z.number({ error: 'Choose the class.' }),
  name: z.string({ error: 'Enter the section name.' }).trim().min(1, 'Enter the section name.').max(64),
  nick_name: z.string({ error: 'Enter a short name.' }).trim().min(1, 'Enter a short name.').max(64).regex(/^[A-Za-z0-9]+$/, 'Use letters and numbers only, e.g. B.'),
  capacity: z.string().regex(/^\d*$/, 'Enter a whole number.').transform((value) => (value ? Number(value) : 0)),
  teacher_id: z.number().nullable(),
})

const valuesFrom = () => ({
  class_id: props.section?.class_id ?? props.classId ?? undefined,
  name: props.section?.name ?? '',
  nick_name: props.section?.nick_name ?? '',
  capacity: props.section?.capacity ? String(props.section.capacity) : '',
  teacher_id: props.section?.teacher?.id ?? null,
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom() as never }, async (values) => {
  const saved = await saveSection(props.section?.id ?? null, values)
  toast.success(props.section ? `${saved.name} is saved.` : `${saved.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom() as never }))

const classOptions = computed(() => props.classes.map((item) => ({ value: item.id, label: item.name })))
const prefix = computed(() => props.classes.find((item) => item.id === form.values.class_id)?.gr_prefix ?? '')
const errors = form.errors
const [classId] = form.defineField('class_id')
const [name, nameAttrs] = form.defineField('name')
const [nick, nickAttrs] = form.defineField('nick_name')
const [capacity, capacityAttrs] = form.defineField('capacity')
const [teacher] = form.defineField('teacher_id')
</script>

<template>
  <Dialog v-model:open="open" :title="section ? `Edit ${section.name}` : 'Add a section'">
    <form id="section-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Class" required :error="errors.class_id">
        <Select v-model="classId" v-bind="f" :options="classOptions" placeholder="Choose" :invalid="!!errors.class_id" :disabled="!!section && section.studying > 0" />
      </FormField>
      <FormField v-slot="f" label="Name" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" placeholder="e.g. Section B" />
      </FormField>
      <FormField
        v-slot="f"
        label="Short name"
        required
        :hint="nick ? `New GR numbers in this section look like ${prefix}${nick}-15` : 'Goes in GR numbers, e.g. B'"
        :error="errors.nick_name"
      >
        <Input v-model="nick" v-bind="{ ...f, ...nickAttrs }" maxlength="64" />
      </FormField>
      <FormField v-slot="f" label="Seats" hint="Leave empty for no limit" :error="errors.capacity">
        <NumberInput v-model="capacity" v-bind="{ ...f, ...capacityAttrs }" maxlength="4" />
      </FormField>
      <FormField v-slot="f" label="Section teacher" :error="errors.teacher_id" class="sm:col-span-2">
        <TeacherSelect v-model="teacher" v-bind="f" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="section-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ section ? 'Save changes' : 'Add section' }}</Button>
    </template>
  </Dialog>
</template>
