<script setup lang="ts">
import { Save } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import NumberInput from '@/components/app/NumberInput.vue'
import { Button, Dialog, Input } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveClass } from '../api'
import type { SchoolClass } from '../types'
import TeacherSelect from './TeacherSelect.vue'

/** Add a class, or change one when `schoolClass` is given. */
const props = defineProps<{ schoolClass?: SchoolClass | null }>()
const emit = defineEmits<{ saved: [schoolClass: SchoolClass] }>()
const open = defineModel<boolean>('open', { default: false })

const schema = z.object({
  name: z.string({ error: 'Enter the class name.' }).trim().min(1, 'Enter the class name.').max(128),
  numeric_name: z.string({ error: 'Enter a number for ordering.' }).regex(/^-?\d+$/, 'Enter a whole number, e.g. 1 for Class 1 or 0 for Prep.').transform(Number),
  gr_prefix: z.string({ error: 'Enter the GR prefix.' }).trim().min(1, 'Enter the GR prefix.').max(12).regex(/^[A-Za-z0-9]+$/, 'Use letters and numbers only.'),
  teacher_id: z.number().nullable(),
})

const valuesFrom = (item?: SchoolClass | null) => ({
  name: item?.name ?? '',
  numeric_name: item?.numeric_name !== null && item?.numeric_name !== undefined ? String(item.numeric_name) : '',
  gr_prefix: item?.gr_prefix ?? '',
  teacher_id: item?.teacher?.id ?? null,
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.schoolClass) }, async (values) => {
  const saved = await saveClass(props.schoolClass?.id ?? null, values)
  toast.success(props.schoolClass ? `${saved.name} is saved.` : `${saved.name} is added, with Section A.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.schoolClass) }))

const errors = form.errors
const [name, nameAttrs] = form.defineField('name')
const [order, orderAttrs] = form.defineField('numeric_name')
const [prefix, prefixAttrs] = form.defineField('gr_prefix')
const [teacher] = form.defineField('teacher_id')
</script>

<template>
  <Dialog v-model:open="open" :title="schoolClass ? `Edit ${schoolClass.name}` : 'Add a class'" :description="schoolClass ? undefined : 'Section A is added with it; add more sections afterwards.'">
    <form id="class-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Name" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" placeholder="e.g. Class 1" />
      </FormField>
      <FormField v-slot="f" label="Order" required hint="0 for Prep, 1 for Class 1, and so on" :error="errors.numeric_name">
        <NumberInput v-model="order" v-bind="{ ...f, ...orderAttrs }" negative maxlength="4" />
      </FormField>
      <FormField
        v-slot="f"
        label="GR prefix"
        required
        :hint="schoolClass ? 'A new prefix is used for new admissions only. GR numbers already given stay the same.' : 'The start of GR numbers, e.g. C1 gives C1A-15'"
        :error="errors.gr_prefix"
      >
        <Input v-model="prefix" v-bind="{ ...f, ...prefixAttrs }" maxlength="12" />
      </FormField>
      <FormField v-slot="f" label="Class teacher" :error="errors.teacher_id">
        <TeacherSelect v-model="teacher" v-bind="f" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="class-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ schoolClass ? 'Save changes' : 'Add class' }}</Button>
    </template>
  </Dialog>
</template>
