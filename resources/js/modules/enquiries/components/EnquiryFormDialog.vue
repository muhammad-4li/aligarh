<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Select, Textarea } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { useClassOptions } from '@/lib/lookups/classes'
import { addEnquiry, updateEnquiry } from '../api'
import type { Enquiry } from '../types'

/** Record an admission enquiry, or change one when `enquiry` is given. Only the basics are needed. */
const props = defineProps<{ enquiry?: Enquiry | null }>()
const emit = defineEmits<{ saved: [enquiry: Enquiry] }>()
const open = defineModel<boolean>('open', { default: false })
const { classes } = useClassOptions()
const today = dayjs().format('YYYY-MM-DD')

const optional = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`).transform((value) => value || null).nullable()
const schema = z.object({
  name: z.string({ error: "Enter the child's name." }).trim().min(1, "Enter the child's name.").max(255),
  father_name: z.string({ error: "Enter the father's name." }).trim().min(1, "Enter the father's name.").max(255),
  gender: z.enum(['Male', 'Female'], { error: 'Choose the gender.' }),
  class_id: z.number({ error: 'Choose the class they want.' }),
  phone: z.string({ error: 'Enter a phone number to call them back.' }).trim().min(1, 'Enter a phone number to call them back.').max(64),
  email: z.string().trim().max(255).refine((value) => value === '' || z.email().safeParse(value).success, 'Enter a valid email address.').transform((value) => value || null).nullable(),
  date_of_visiting: z.string({ error: 'Enter the date they came.' }).min(1, 'Enter the date they came.').refine((date) => date <= today, 'The visit date cannot be in the future.'),
  date_of_birth: z.string().transform((value) => value || null).nullable().refine((date) => !date || date < today, 'The date of birth must be in the past.'),
  place_of_birth: optional(512),
  religion: optional(255),
  address: optional(1024),
  last_school: optional(1024),
  seeking_class: optional(32),
  remarks: optional(1000),
})

function valuesFrom(enquiry?: Enquiry | null) {
  return {
    name: enquiry?.name ?? '',
    father_name: enquiry?.father_name ?? '',
    gender: (enquiry?.gender === 'Male' || enquiry?.gender === 'Female' ? enquiry.gender : undefined) as 'Male' | 'Female' | undefined,
    class_id: enquiry?.class?.id,
    phone: enquiry?.phone ?? '',
    email: enquiry?.email ?? '',
    date_of_visiting: enquiry?.date_of_visiting ?? today,
    date_of_birth: enquiry?.date_of_birth ?? '',
    place_of_birth: enquiry?.place_of_birth ?? '',
    religion: enquiry?.religion ?? '',
    address: enquiry?.address ?? '',
    last_school: enquiry?.last_school ?? '',
    seeking_class: enquiry?.seeking_class ?? '',
    remarks: enquiry?.remarks ?? '',
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.enquiry) as never }, async (values) => {
  const saved = props.enquiry ? await updateEnquiry(props.enquiry.id, values) : await addEnquiry(values)
  toast.success(props.enquiry ? 'The enquiry is saved.' : `The enquiry for ${saved.name} is recorded.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.enquiry) as never }))

const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const genderOptions = [{ value: 'Male' as const, label: 'Boy' }, { value: 'Female' as const, label: 'Girl' }]
const errors = form.errors
const [name, nameAttrs] = form.defineField('name')
const [fatherName, fatherNameAttrs] = form.defineField('father_name')
const [gender] = form.defineField('gender')
const [classId] = form.defineField('class_id')
const [phone, phoneAttrs] = form.defineField('phone')
const [email, emailAttrs] = form.defineField('email')
const [visited, visitedAttrs] = form.defineField('date_of_visiting')
const [birth, birthAttrs] = form.defineField('date_of_birth')
const [placeOfBirth, placeOfBirthAttrs] = form.defineField('place_of_birth')
const [religion, religionAttrs] = form.defineField('religion')
const [address, addressAttrs] = form.defineField('address')
const [lastSchool, lastSchoolAttrs] = form.defineField('last_school')
const [seekingClass, seekingClassAttrs] = form.defineField('seeking_class')
const [remarks, remarksAttrs] = form.defineField('remarks')
</script>

<template>
  <Dialog
    v-model:open="open"
    size="lg"
    :title="enquiry ? `Edit the enquiry for ${enquiry.name}` : 'Record an admission enquiry'"
    :description="enquiry ? undefined : 'For a family who visited or called about admission. Fields marked * are needed; the rest can wait.'"
  >
    <form id="enquiry-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Child's name" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Father's name" required :error="errors.father_name">
        <Input v-model="fatherName" v-bind="{ ...f, ...fatherNameAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Boy or girl" required :error="errors.gender">
        <Select v-model="gender" v-bind="f" :options="genderOptions" placeholder="Choose" :invalid="!!errors.gender" />
      </FormField>
      <FormField v-slot="f" label="Class wanted" required :error="errors.class_id">
        <Select v-model="classId" v-bind="f" :options="classOptions" placeholder="Choose" :invalid="!!errors.class_id" />
      </FormField>
      <FormField v-slot="f" label="Phone" required :error="errors.phone">
        <Input v-model="phone" v-bind="{ ...f, ...phoneAttrs }" type="tel" inputmode="tel" placeholder="0300 1234567" />
      </FormField>
      <FormField v-slot="f" label="Visited on" required :error="errors.date_of_visiting">
        <DateInput v-model="visited" v-bind="{ ...f, ...visitedAttrs }" :max="today" />
      </FormField>
      <FormField v-slot="f" label="Date of birth" :error="errors.date_of_birth">
        <DateInput v-model="birth" v-bind="{ ...f, ...birthAttrs }" :max="today" />
      </FormField>
      <FormField v-slot="f" label="Email" :error="errors.email">
        <Input v-model="email" v-bind="{ ...f, ...emailAttrs }" type="email" />
      </FormField>
      <FormField v-slot="f" label="Previous school" :error="errors.last_school">
        <Input v-model="lastSchool" v-bind="{ ...f, ...lastSchoolAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Class asked for" hint="If different, e.g. Prep" :error="errors.seeking_class">
        <Input v-model="seekingClass" v-bind="{ ...f, ...seekingClassAttrs }" maxlength="32" />
      </FormField>
      <FormField v-slot="f" label="Place of birth" :error="errors.place_of_birth">
        <Input v-model="placeOfBirth" v-bind="{ ...f, ...placeOfBirthAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Religion" :error="errors.religion">
        <Input v-model="religion" v-bind="{ ...f, ...religionAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Address" :error="errors.address" class="sm:col-span-2">
        <Textarea v-model="address" v-bind="{ ...f, ...addressAttrs }" rows="2" />
      </FormField>
      <FormField v-slot="f" label="Notes" hint="e.g. Will bring the B-Form on Monday" :error="errors.remarks" class="sm:col-span-2">
        <Textarea v-model="remarks" v-bind="{ ...f, ...remarksAttrs }" rows="2" maxlength="1000" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="enquiry-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ enquiry ? 'Save changes' : 'Save enquiry' }}</Button>
    </template>
  </Dialog>
</template>
