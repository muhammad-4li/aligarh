<script setup lang="ts">
import { RefreshCw, Save, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, RouterLink, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, ChoiceGroup, Input, Skeleton, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useServerForm } from '@/lib/form'
import PhotoPicker from '@/modules/students/components/PhotoPicker.vue'
import { getStaff, removeStaffPhoto, saveStaff, uploadStaffPhoto } from '../api'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'
import PhoneInput from '@/components/app/PhoneInput.vue'
import EmailInput from '@/components/app/EmailInput.vue'
import CnicInput from '@/components/app/CnicInput.vue'
import { emailField, isPersonName, NAME_PROBLEM, phoneField } from '@/lib/contact'

/** Add a teacher or employee (no id), or change one. */
const props = defineProps<{ kind: StaffKind; id?: number }>()
const config = computed(() => staffKinds[props.kind])
const isTeacher = props.kind === 'teacher'
const editing = computed(() => props.id !== undefined)
const router = useRouter()
const confirm = useConfirm()
const today = dayjs().format('YYYY-MM-DD')

const person = ref<StaffMember | null>(null)
const loading = ref(editing.value)
const loadError = ref<ApiError | null>(null)
const photo = ref<File | null>(null)
const removeCurrent = ref(false)
let saved = false

useHead({ title: computed(() => (editing.value ? `Edit ${person.value?.name ?? config.value.one}` : `Add a ${config.value.one}`)) })

const optional = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`).transform((v) => v || null).nullable()
const required = (message: string, max = 255) => z.string({ error: message }).trim().min(1, message).max(max)
const schema = z.object({
  name: required('Enter the name.').refine(isPersonName, NAME_PROBLEM),
  gender: z.enum(['Male', 'Female'], { error: 'Choose the gender.' }),
  email: emailField(),
  phone: phoneField(),
  address: optional(1024),
  salary: z.string({ error: 'Enter the monthly salary (0 if none).' }).regex(/^\d+$/, 'Enter the monthly salary (0 if none).').transform(Number),
  date_of_birth: z.string().transform((v) => v || null).nullable().refine((d) => !d || d < today, 'The date of birth must be in the past.'),
  date_of_joining: z.string().transform((v) => v || null).nullable().refine((d) => !d || d <= today, 'The joining date cannot be in the future.'),
  id_card: optional(255).refine((v) => !v || /[a-z]/i.test(v) || v.replace(/\D/g, '').length === 13, 'A CNIC has 13 digits, e.g. 42101-1234567-1.'),
  religion: isTeacher ? optional(255) : required('Enter the religion.'),
  qualification: isTeacher ? required('Enter the qualification, e.g. B.Ed.', 1024) : optional(1024),
  subject: optional(255),
  f_name: optional(255).refine(isPersonName, NAME_PROBLEM),
  husband_name: optional(255).refine(isPersonName, NAME_PROBLEM),
  role: isTeacher ? optional(255) : required('Enter the job, e.g. Accountant.'),
})

const blank = {
  name: '', gender: undefined, email: '', phone: '', address: '', salary: null, date_of_birth: '', date_of_joining: today,
  id_card: '', religion: '', qualification: '', subject: '', f_name: '', husband_name: '', role: '',
}
function fromPerson(s: StaffMember) {
  return {
    name: s.name, gender: s.gender === 'Male' || s.gender === 'Female' ? s.gender : undefined, email: s.email ?? '', phone: s.phone ?? '',
    address: s.address ?? '', salary: s.salary ? String(Math.round(Number(s.salary))) : '0', date_of_birth: s.date_of_birth ?? '',
    date_of_joining: s.date_of_joining ?? '', id_card: s.id_card ?? '', religion: s.religion ?? '', qualification: s.qualification ?? '',
    subject: s.subject ?? '', f_name: s.father_name ?? '', husband_name: s.husband_name ?? '', role: s.role ?? '',
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: blank as never }, async (values) => {
  const payload = isTeacher ? { ...values, role: undefined } : { ...values, subject: undefined, f_name: undefined, husband_name: undefined }
  const result = await saveStaff(config.value, props.id ?? null, payload)
  try {
    if (photo.value) await uploadStaffPhoto(config.value, result.id, photo.value)
    else if (removeCurrent.value && editing.value) await removeStaffPhoto(config.value, result.id)
  } catch (failure) {
    toast.warning(`The details are saved, but the photo could not be: ${toApiError(failure).message}`)
  }
  saved = true
  toast.success(editing.value ? `${result.name}'s details are saved.` : `${result.name} is added.`)
  await router.replace({ name: props.kind, params: { id: result.id } })
})

const errors = form.errors
const [name, nameAttrs] = form.defineField('name')
const [gender] = form.defineField('gender')
const [email, emailAttrs] = form.defineField('email')
const [phone, phoneAttrs] = form.defineField('phone')
const [address, addressAttrs] = form.defineField('address')
const [salary, salaryAttrs] = form.defineField('salary')
const [birth, birthAttrs] = form.defineField('date_of_birth')
const [joined, joinedAttrs] = form.defineField('date_of_joining')
const [idCard, idCardAttrs] = form.defineField('id_card')
const [religion, religionAttrs] = form.defineField('religion')
const [qualification, qualificationAttrs] = form.defineField('qualification')
const [subject, subjectAttrs] = form.defineField('subject')
const [fName, fNameAttrs] = form.defineField('f_name')
const [husband, husbandAttrs] = form.defineField('husband_name')
const [role, roleAttrs] = form.defineField('role')

async function load(): Promise<void> {
  if (props.id === undefined) return
  loading.value = true
  loadError.value = null
  try {
    person.value = await getStaff(config.value, props.id)
    form.resetForm({ values: fromPerson(person.value) as never })
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

onBeforeRouteLeave(async () => {
  if (saved || !(form.meta.value.dirty || photo.value || removeCurrent.value)) return true
  return confirm({ title: 'Leave without saving?', description: 'The changes you made will be lost.', confirmLabel: 'Leave', cancelLabel: 'Keep editing', danger: true })
})
const cancelTo = computed(() => (props.id !== undefined ? { name: props.kind, params: { id: props.id } } : { name: config.value.path }))
</script>

<template>
  <div>
    <PageHeader :title="editing ? `Edit ${person?.name ?? config.one}` : `Add a ${config.one}`">
      <template #breadcrumbs>
        <Breadcrumbs :items="[{ label: config.many, to: { name: config.path } }, ...(person ? [{ label: person.name, to: { name: kind, params: { id: person.id } } }] : []), { label: editing ? 'Edit' : 'Add' }]" />
      </template>
    </PageHeader>

    <div v-if="loading" aria-busy="true"><Skeleton class="h-96 rounded-lg" /></div>

    <Card v-else-if="loadError">
      <EmptyState :icon="TriangleAlert" title="The details could not be loaded" :description="loadError.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <form v-else class="grid gap-6" novalidate @submit="submit">
      <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
          <Card>
            <CardHeader title="Personal details" />
            <CardContent class="grid gap-4 sm:grid-cols-2">
              <FormField v-slot="f" label="Name" required :error="errors.name"><Input v-model="name" v-bind="{ ...f, ...nameAttrs }" autocomplete="off" /></FormField>
              <FormField v-slot="f" label="Gender" required :error="errors.gender">
                <ChoiceGroup v-model="gender" v-bind="f" :options="[{ value: 'Male', label: 'Male' }, { value: 'Female', label: 'Female' }]" :invalid="!!errors.gender" />
              </FormField>
              <template v-if="isTeacher">
                <FormField v-slot="f" label="Father's name" :error="errors.f_name"><Input v-model="fName" v-bind="{ ...f, ...fNameAttrs }" /></FormField>
                <FormField v-slot="f" label="Husband's name" :error="errors.husband_name"><Input v-model="husband" v-bind="{ ...f, ...husbandAttrs }" /></FormField>
              </template>
              <FormField v-slot="f" label="Date of birth" :error="errors.date_of_birth"><DateInput v-model="birth" v-bind="{ ...f, ...birthAttrs }" :max="today" /></FormField>
              <FormField v-slot="f" label="Religion" :required="!isTeacher" :error="errors.religion"><Input v-model="religion" v-bind="{ ...f, ...religionAttrs }" /></FormField>
              <FormField v-slot="f" label="ID card no." hint="CNIC, e.g. 42101-1234567-1, or a passport number" :error="errors.id_card"><CnicInput v-model="idCard" v-bind="{ ...f, ...idCardAttrs }" /></FormField>
              <FormField v-slot="f" label="Phone" :error="errors.phone"><PhoneInput v-model="phone" v-bind="{ ...f, ...phoneAttrs }" /></FormField>
              <FormField v-slot="f" label="Email" hint="Also used for their login, if they have one" :error="errors.email" class="sm:col-span-2"><EmailInput v-model="email" v-bind="{ ...f, ...emailAttrs }" /></FormField>
              <FormField v-slot="f" label="Address" :error="errors.address" class="sm:col-span-2"><Textarea v-model="address" v-bind="{ ...f, ...addressAttrs }" rows="2" /></FormField>
            </CardContent>
          </Card>
          <Card>
            <CardHeader title="Job" />
            <CardContent class="grid gap-4 sm:grid-cols-2">
              <FormField v-if="isTeacher" v-slot="f" label="Main subject" :error="errors.subject"><Input v-model="subject" v-bind="{ ...f, ...subjectAttrs }" placeholder="e.g. Mathematics" /></FormField>
              <FormField v-else v-slot="f" label="Job" required :error="errors.role"><Input v-model="role" v-bind="{ ...f, ...roleAttrs }" placeholder="e.g. Accountant" /></FormField>
              <FormField v-slot="f" label="Qualification" :required="isTeacher" :error="errors.qualification"><Input v-model="qualification" v-bind="{ ...f, ...qualificationAttrs }" placeholder="e.g. B.Ed" /></FormField>
              <FormField v-slot="f" label="Monthly salary" required :error="errors.salary"><MoneyInput v-model="salary" v-bind="{ ...f, ...salaryAttrs }" /></FormField>
              <FormField v-slot="f" label="Joined on" :error="errors.date_of_joining"><DateInput v-model="joined" v-bind="{ ...f, ...joinedAttrs }" :max="today" /></FormField>
            </CardContent>
          </Card>
        </div>
        <Card class="content-start">
          <CardHeader title="Photo" />
          <CardContent><PhotoPicker v-model:file="photo" v-model:remove="removeCurrent" :name="name ?? ''" :current-url="person?.photo_url ?? null" /></CardContent>
        </Card>
      </div>

      <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8 print:hidden">
        <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p v-if="Object.keys(errors).length" class="mr-auto text-sm font-medium text-danger" role="status">Some fields need attention.</p>
          <Button as-child variant="outline"><RouterLink :to="cancelTo">Cancel</RouterLink></Button>
          <Button type="submit" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ editing ? 'Save changes' : `Add ${config.one}` }}</Button>
        </div>
      </div>
    </form>
  </div>
</template>
