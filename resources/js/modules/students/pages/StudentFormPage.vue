<script setup lang="ts">
import { Plus, RefreshCw, Save, Trash2, TriangleAlert, UserPlus } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { useFieldArray } from 'vee-validate'
import { computed, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, RouterLink, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Alert, Button, Card, CardContent, CardHeader, ChoiceGroup, Combobox, Input, Select, Skeleton, Switch, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useServerForm } from '@/lib/form'
import { useClassOptions } from '@/lib/lookups/classes'
import { guardianLabel, useGuardianOptions, type GuardianOption } from '@/lib/lookups/guardians'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { admitStudent, getAdmissionInfo, getStudent, removePhoto, updateStudent, uploadPhoto } from '../api'
import { getEnquiry } from '@/modules/enquiries/api'
import type { Enquiry } from '@/modules/enquiries/types'
import GuardianFormDialog from '@/modules/guardians/components/GuardianFormDialog.vue'
import PhotoPicker from '../components/PhotoPicker.vue'
import type { AdmissionInfo, StudentInput, StudentProfile } from '../types'
import PhoneInput from '@/components/app/PhoneInput.vue'
import EmailInput from '@/components/app/EmailInput.vue'
import { emailField, isPersonName, NAME_PROBLEM, phoneField } from '@/lib/contact'

/** Admit a student (no id) or edit one. Fees are set at admission; later changes belong to the fee screens. */
const props = defineProps<{ id?: number }>()
const editing = computed(() => props.id !== undefined)
const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const confirm = useConfirm()

const today = dayjs().format('YYYY-MM-DD')
const { classes } = useClassOptions()
const guardianLookup = useGuardianOptions()
const guardians = guardianLookup.guardians

const student = ref<StudentProfile | null>(null)
const admissionInfo = ref<AdmissionInfo | null>(null)
/** The admission enquiry this admission comes from ("Admit" on an enquiry). */
const enquiry = ref<Enquiry | null>(null)
const loading = ref(true)
const loadError = ref<ApiError | null>(null)
const guardianOpen = ref(false)
const photo = ref<File | null>(null)
const removeCurrentPhoto = ref(false)
const photoError = ref<string>()
let saved = false

const mayChangeClass = computed(() => !editing.value || auth.can('students.class_edit'))

useHead({ title: computed(() => (editing.value ? `Edit ${student.value?.name ?? 'student'}` : 'Admit a student')) })

// ---- Form (rules depend on admitting or editing, and on whether the class may change) -------------------------------------------------------------------------------------

const text = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`)
const optional = (max: number) => text(max).transform((value) => value || null).nullable().optional()
const required = (message: string, max = 255) => z.string({ error: message }).trim().min(1, message).max(max, `Keep this under ${max} characters.`)
const wholeRupees = (message: string) => z.string({ error: message }).regex(/^\d+$/, message).transform(Number)

const fee = z.object({
  name: required('Give the fee a name.', 256),
  amount: wholeRupees('Enter the amount.'),
  one_time: z.boolean(),
  active: z.boolean(),
})

const schema = z
  .object({
    name: required("Enter the student's name.", 256).refine(isPersonName, NAME_PROBLEM),
    father_name: required("Enter the father's name.").refine(isPersonName, NAME_PROBLEM),
    gender: z.enum(['Male', 'Female'], { error: 'Choose the gender.' }),
    date_of_birth: z.string({ error: 'Enter the date of birth.' }).min(1, 'Enter the date of birth.').refine((date) => date < today, 'The date of birth must be in the past.'),
    place_of_birth: optional(512),
    religion: optional(255),
    phone: phoneField().optional(),
    email: emailField().optional(),
    address: optional(1024),
    guardian_id: z.number({ error: 'Choose the guardian, or add a new one.' }),
    guardian_relation: required('Say how the guardian is related, e.g. Father.'),
    class_id: mayChangeClass.value ? z.number({ error: 'Choose the class.' }) : z.number().optional(),
    section_id: mayChangeClass.value ? z.number({ error: 'Choose the section.' }) : z.number().optional(),
    gr_number: editing.value
      ? z.string().optional()
      : required('Enter the GR number.', 20).regex(/^[A-Za-z0-9]+$/, 'Use letters and numbers only.'),
    gr_no: editing.value ? required('Enter the GR number.', 64) : z.string().optional(),
    date_of_admission: z.string({ error: 'Enter the admission date.' }).min(1, 'Enter the admission date.').refine((date) => date <= today, 'The admission date cannot be in the future.'),
    date_of_enrolled: z.string({ error: 'Enter the enrolment date.' }).min(1, 'Enter the enrolment date.'),
    receipt_no: optional(11),
    last_school: optional(1024),
    seeking_class: optional(32),
    tuition_fee: editing.value
      ? z.string().nullable().optional()
      : z.string({ error: 'Enter the monthly tuition fee (0 if none).' }).min(1, 'Enter the monthly tuition fee (0 if none).'),
    late_fee: z.string().nullable().optional(),
    discount: z.string().nullable().optional(),
    additional_fees: z.array(fee).max(20).optional(),
  })
  .superRefine((values, ctx) => {
    const issue = (path: string, message: string) => ctx.addIssue({ code: 'custom', path: [path], message })
    if (values.date_of_birth && values.date_of_admission && values.date_of_admission <= values.date_of_birth) {
      issue('date_of_admission', 'The admission date must be after the date of birth.')
    }
    if (editing.value) return
    const names = (values.additional_fees ?? []).map((item) => item.name.toLowerCase())
    names.forEach((name, index) => {
      if (name && names.indexOf(name) !== index) ctx.addIssue({ code: 'custom', path: ['additional_fees', index, 'name'], message: 'Two fees have the same name.' })
    })
    if (Number(values.discount ?? 0) > feeTotals.value.total) issue('discount', 'The discount cannot be more than the total fee.')
  })

type FeeRow = { name: string; amount: string | null; one_time: boolean; active: boolean }

const blank = {
  name: '', father_name: '', gender: undefined, date_of_birth: '', place_of_birth: '', religion: '', phone: '', email: '', address: '',
  guardian_id: undefined, guardian_relation: 'Father', class_id: undefined, section_id: undefined, gr_number: '', gr_no: '',
  date_of_admission: today, date_of_enrolled: today, receipt_no: '', last_school: '', seeking_class: '',
  tuition_fee: null, late_fee: '0', discount: '0', additional_fees: [] as FeeRow[],
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: blank as never }, async (values) => {
  const payload = toPayload(values)
  let result: StudentProfile
  try {
    result = editing.value ? await updateStudent(props.id!, payload) : await admitStudent(payload)
  } catch (failure) {
    const error = toApiError(failure)
    if (error.status === 409) admissionInfo.value = await getAdmissionInfo().catch(() => admissionInfo.value)
    throw failure
  }

  await savePhoto(result)
  saved = true
  toast.success(editing.value ? `${result.name}'s details are saved.` : `${result.name} is admitted with GR number ${result.gr_no}.`)
  await router.replace({ name: 'student', params: { id: result.id } })
})

const errors = form.errors
const values = form.values
const [name, nameAttrs] = form.defineField('name')
const [fatherName, fatherNameAttrs] = form.defineField('father_name')
const [gender, genderAttrs] = form.defineField('gender')
const [dateOfBirth, dateOfBirthAttrs] = form.defineField('date_of_birth')
const [placeOfBirth, placeOfBirthAttrs] = form.defineField('place_of_birth')
const [religion, religionAttrs] = form.defineField('religion')
const [phone, phoneAttrs] = form.defineField('phone')
const [email, emailAttrs] = form.defineField('email')
const [address, addressAttrs] = form.defineField('address')
const [guardianId] = form.defineField('guardian_id')
const [relation, relationAttrs] = form.defineField('guardian_relation')
const [classId] = form.defineField('class_id')
const [sectionId] = form.defineField('section_id')
const [grNumber, grNumberAttrs] = form.defineField('gr_number')
const [grNo, grNoAttrs] = form.defineField('gr_no')
const [dateOfAdmission, dateOfAdmissionAttrs] = form.defineField('date_of_admission')
const [dateOfEnrolled, dateOfEnrolledAttrs] = form.defineField('date_of_enrolled')
const [receiptNo, receiptNoAttrs] = form.defineField('receipt_no')
const [lastSchool, lastSchoolAttrs] = form.defineField('last_school')
const [seekingClass, seekingClassAttrs] = form.defineField('seeking_class')
const [tuitionFee, tuitionFeeAttrs] = form.defineField('tuition_fee')
const [lateFee, lateFeeAttrs] = form.defineField('late_fee')
const [discount, discountAttrs] = form.defineField('discount')
const { fields: feeRows, push: pushFee, remove: removeFee } = useFieldArray<FeeRow>('additional_fees')

/** Field errors by path, including the additional fee rows ("additional_fees.0.name"). */
const errorAt = (path: string): string | undefined => (errors.value as Record<string, string | undefined>)[path]

function toPayload(parsed: z.output<typeof schema>): StudentInput {
  const payload: StudentInput = {
    name: parsed.name,
    father_name: parsed.father_name,
    gender: parsed.gender,
    date_of_birth: parsed.date_of_birth,
    place_of_birth: parsed.place_of_birth ?? null,
    religion: parsed.religion ?? null,
    phone: parsed.phone ?? null,
    email: parsed.email ?? null,
    address: parsed.address ?? null,
    guardian_id: parsed.guardian_id,
    guardian_relation: parsed.guardian_relation,
    date_of_admission: parsed.date_of_admission,
    date_of_enrolled: parsed.date_of_enrolled,
    receipt_no: parsed.receipt_no ?? null,
    last_school: parsed.last_school ?? null,
    seeking_class: parsed.seeking_class ?? null,
  }
  if (mayChangeClass.value) {
    payload.class_id = parsed.class_id
    payload.section_id = parsed.section_id
  }
  if (editing.value) {
    payload.gr_no = parsed.gr_no
  } else {
    payload.gr_number = parsed.gr_number
    payload.tuition_fee = Number(parsed.tuition_fee ?? 0)
    payload.late_fee = Number(parsed.late_fee ?? 0)
    payload.discount = Number(parsed.discount ?? 0)
    payload.additional_fees = parsed.additional_fees ?? []
    if (enquiry.value && !enquiry.value.student) payload.enquiry_id = enquiry.value.id
  }
  return payload
}

async function savePhoto(result: StudentProfile): Promise<void> {
  try {
    if (photo.value) await uploadPhoto(result.id, photo.value)
    else if (removeCurrentPhoto.value && editing.value) await removePhoto(result.id)
  } catch (failure) {
    const error = toApiError(failure)
    toast.warning(`${editing.value ? 'The details are saved' : `${result.name} is admitted`}, but the photo could not be saved: ${error.fields.photo ?? error.message}`)
  }
}

// ---- Class, section and GR number --------------------------------------------------------------

const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const chosenClass = computed(() => classes.value.find((item) => item.id === classId.value))
const sectionOptions = computed(() => (chosenClass.value?.sections ?? []).map((item) => ({ value: item.id, label: item.name })))
const chosenSection = computed(() => chosenClass.value?.sections.find((item) => item.id === sectionId.value))

watch(classId, () => {
  const sections = chosenClass.value?.sections ?? []
  if (sections.some((item) => item.id === sectionId.value)) return
  sectionId.value = sections.length === 1 ? sections[0]!.id : undefined
})

const fullGr = computed(() => {
  if (!chosenClass.value || !chosenSection.value || !grNumber.value) return null
  return `${chosenClass.value.gr_prefix}${chosenSection.value.gr_part}-${grNumber.value}`
})

const classChanged = computed(() => editing.value && student.value?.class && classId.value !== student.value.class.id)

// ---- Guardian ---------------------------------------------------------------------------------

const guardianOptions = computed(() => guardians.value.map((item) => ({ value: item.id, label: guardianLabel(item) })))
const relations = ['Father', 'Mother', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt', 'Brother', 'Sister']

function onGuardianAdded(guardian: GuardianOption): void {
  guardianLookup.add(guardian)
  guardianId.value = guardian.id
}

// ---- Fees -------------------------------------------------------------------------------------

const feeTotals = computed(() => {
  const tuition = Number(values.tuition_fee ?? 0)
  const extra = (values.additional_fees as FeeRow[] | undefined ?? []).filter((item) => item.active).reduce((sum, item) => sum + Number(item.amount ?? 0), 0)
  const total = tuition + extra
  return { tuition, extra, total, net: Math.max(total - Number(values.discount ?? 0), 0) }
})

function addFee(): void {
  pushFee({ name: '', amount: null, one_time: false, active: true })
}

// ---- Loading and leaving ------------------------------------------------------------------------

async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    const lookups = Promise.all([useClassOptions().ready, guardianLookup.ready])
    if (props.id !== undefined) {
      const [loaded] = await Promise.all([getStudent(props.id), lookups])
      student.value = loaded
      form.resetForm({ values: fromStudent(loaded) as never })
    } else {
      const [info] = await Promise.all([getAdmissionInfo(), lookups])
      admissionInfo.value = info
      const start: Record<string, unknown> = { ...blank }
      // The school's default fees (set under Default fees), as the classic admission form starts with them.
      if (info.default_fees) {
        start.tuition_fee = String(info.default_fees.tuition_fee)
        start.late_fee = String(info.default_fees.late_fee)
        start.additional_fees = info.default_fees.additional_fees.map((fee) => ({ ...fee, amount: String(fee.amount) }))
      }
      // "Admit a child" from a guardian's page fills in the guardian.
      const guardianFromLink = Number(route.query.guardian)
      if (guardians.value.some((item) => item.id === guardianFromLink)) start.guardian_id = guardianFromLink
      // "Admit" on an admission enquiry fills in what the family told us.
      if (route.query.enquiry) {
        enquiry.value = await getEnquiry(Number(route.query.enquiry))
        if (!enquiry.value.student) Object.assign(start, fromEnquiry(enquiry.value))
      }
      form.resetForm({ values: start as never })
    }
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function fromEnquiry(e: Enquiry) {
  return {
    name: e.name,
    father_name: e.father_name,
    gender: e.gender === 'Male' || e.gender === 'Female' ? e.gender : undefined,
    date_of_birth: e.date_of_birth ?? '',
    place_of_birth: e.place_of_birth ?? '',
    religion: e.religion ?? '',
    phone: e.phone ?? '',
    email: e.email ?? '',
    address: e.address ?? '',
    last_school: e.last_school ?? '',
    seeking_class: e.seeking_class ?? '',
    class_id: e.class?.id,
  }
}

function fromStudent(s: StudentProfile) {
  return {
    ...blank,
    name: s.name,
    father_name: s.father_name ?? '',
    gender: s.gender === 'Male' || s.gender === 'Female' ? s.gender : undefined,
    date_of_birth: s.date_of_birth ?? '',
    place_of_birth: s.place_of_birth ?? '',
    religion: s.religion ?? '',
    phone: s.phone ?? '',
    email: s.email ?? '',
    address: s.address ?? '',
    guardian_id: s.guardian?.id,
    guardian_relation: s.guardian?.relation ?? '',
    class_id: s.class?.id,
    section_id: s.section?.id,
    gr_no: s.gr_no,
    date_of_admission: s.date_of_admission ?? '',
    date_of_enrolled: s.date_of_enrolled ?? '',
    receipt_no: s.receipt_no ?? '',
    last_school: s.last_school ?? '',
    seeking_class: s.seeking_class ?? '',
  }
}

const schoolFull = computed(() => !editing.value && admissionInfo.value?.places_left === 0)
/** Users with only "admit from an enquiry" need one to start from. */
const needsEnquiry = computed(() => !editing.value && !auth.can('students.add') && !(enquiry.value && !enquiry.value.student))
const placesLow = computed(() => !editing.value && (admissionInfo.value?.places_left ?? Infinity) <= 10 && !schoolFull.value)

onBeforeRouteLeave(async () => {
  if (saved || !(form.meta.value.dirty || photo.value || removeCurrentPhoto.value)) return true
  return confirm({
    title: 'Leave without saving?',
    description: editing.value ? 'The changes you made to this student will be lost.' : 'The admission form you filled in will be lost.',
    confirmLabel: 'Leave',
    cancelLabel: 'Keep editing',
    danger: true,
  })
})

const cancelTarget = computed(() => (props.id !== undefined ? { name: 'student', params: { id: props.id } } : { name: 'students' }))
</script>

<template>
  <div>
    <PageHeader
      :title="editing ? (student ? `Edit ${student.name}` : 'Edit student') : 'Admit a student'"
      :description="editing ? 'Change the student\'s details. Fees are changed on the fee screens.' : 'Fill in the admission form. Fields marked * are needed.'"
    >
      <template #breadcrumbs>
        <Breadcrumbs
          :items="[
            { label: 'Students', to: { name: 'students' } },
            ...(student ? [{ label: student.name, to: { name: 'student', params: { id: student.id } } }] : []),
            { label: editing ? 'Edit' : 'Admit' },
          ]"
        />
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-6" aria-busy="true" aria-label="Loading the form">
      <Skeleton class="h-64 rounded-lg" /><Skeleton class="h-48 rounded-lg" />
    </div>

    <Card v-else-if="loadError">
      <EmptyState :icon="TriangleAlert" :title="loadError.status === 404 ? 'Student not found' : 'The form could not be loaded'" :description="loadError.message">
        <Button v-if="loadError.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'students' }">Back to students</RouterLink></Button>
      </EmptyState>
    </Card>

    <form v-else id="student-form" class="grid gap-6" novalidate @submit="submit">
      <Alert v-if="enquiry?.student" tone="warning" title="Already admitted">
        <p>{{ enquiry.student.name }} was already admitted from this enquiry. Fill in the form only to admit a different child.</p>
      </Alert>
      <Alert v-else-if="enquiry" tone="info" :title="`Admitting from the enquiry of ${formatDate(enquiry.date_of_visiting) || 'an earlier visit'}`">
        <p>The details the family gave are filled in. Check them, choose the guardian and the section, and set the fees.</p>
      </Alert>
      <Alert v-if="needsEnquiry" tone="warning" title="Start from an admission enquiry">
        <p>
          You can admit students from an admission enquiry only.
          <RouterLink :to="{ name: 'enquiries' }" class="font-medium underline">Open the enquiries</RouterLink> and choose Admit on one.
        </p>
      </Alert>
      <Alert v-if="schoolFull" tone="danger" title="The school is full">
        <p>{{ admissionInfo?.studying }} students are studying, which is the limit of {{ admissionInfo?.capacity }} for this school. Ask the school owner to raise the limit before admitting more.</p>
      </Alert>
      <Alert v-else-if="placesLow" tone="warning" :title="`${admissionInfo?.places_left} places left`">
        <p>The school can have {{ admissionInfo?.capacity }} students and {{ admissionInfo?.studying }} are studying now.</p>
      </Alert>

      <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
          <Card>
            <CardHeader title="Student" description="As written on the birth certificate or B-Form." />
            <CardContent class="grid gap-4 sm:grid-cols-2">
              <FormField v-slot="f" label="Student's name" required :error="errors.name">
                <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" autocomplete="off" />
              </FormField>
              <FormField v-slot="f" label="Father's name" required :error="errors.father_name">
                <Input v-model="fatherName" v-bind="{ ...f, ...fatherNameAttrs }" autocomplete="off" />
              </FormField>
              <FormField v-slot="f" label="Gender" required :error="errors.gender">
                <ChoiceGroup v-model="gender" v-bind="{ ...f, ...genderAttrs }" :options="[{ value: 'Male', label: 'Male' }, { value: 'Female', label: 'Female' }]" :invalid="!!errors.gender" />
              </FormField>
              <FormField v-slot="f" label="Date of birth" required :error="errors.date_of_birth">
                <DateInput v-model="dateOfBirth" v-bind="{ ...f, ...dateOfBirthAttrs }" :max="today" />
              </FormField>
              <FormField v-slot="f" label="Place of birth" :error="errors.place_of_birth">
                <Input v-model="placeOfBirth" v-bind="{ ...f, ...placeOfBirthAttrs }" placeholder="e.g. Karachi" />
              </FormField>
              <FormField v-slot="f" label="Religion" :error="errors.religion">
                <Input v-model="religion" v-bind="{ ...f, ...religionAttrs }" placeholder="e.g. Islam" />
              </FormField>
              <FormField v-slot="f" label="Phone" :error="errors.phone">
                <PhoneInput v-model="phone" v-bind="{ ...f, ...phoneAttrs }" />
              </FormField>
              <FormField v-slot="f" label="Email" :error="errors.email">
                <EmailInput v-model="email" v-bind="{ ...f, ...emailAttrs }" />
              </FormField>
              <FormField v-slot="f" label="Address" :error="errors.address" class="sm:col-span-2">
                <Textarea v-model="address" v-bind="{ ...f, ...addressAttrs }" rows="2" />
              </FormField>
            </CardContent>
          </Card>

          <Card>
            <CardHeader title="Guardian" description="Brothers and sisters share one guardian, so pick theirs if they study here." />
            <CardContent class="grid gap-4 sm:grid-cols-2">
              <FormField v-slot="f" label="Guardian" required :error="errors.guardian_id" class="sm:col-span-2">
                <div class="flex gap-2">
                  <Combobox v-model="guardianId" v-bind="f" :options="guardianOptions" placeholder="Type a name or phone number…" empty-text="No guardian matches. Add a new one." :invalid="!!errors.guardian_id" class="flex-1" />
                  <Button v-if="auth.can('guardian.add')" type="button" variant="outline" @click="guardianOpen = true"><UserPlus aria-hidden="true" />New</Button>
                </div>
              </FormField>
              <FormField v-slot="f" label="Relation to the student" required :error="errors.guardian_relation">
                <Input v-model="relation" v-bind="{ ...f, ...relationAttrs }" list="guardian-relations" />
              </FormField>
              <datalist id="guardian-relations"><option v-for="item in relations" :key="item" :value="item" /></datalist>
            </CardContent>
          </Card>

          <Card v-if="!editing">
            <CardHeader title="Fees" description="The monthly fee on this student's invoices. Whole rupees." />
            <CardContent class="grid gap-5">
              <div class="grid gap-4 sm:grid-cols-3">
                <FormField v-slot="f" label="Tuition fee" required :error="errors.tuition_fee">
                  <MoneyInput v-model="tuitionFee" v-bind="{ ...f, ...tuitionFeeAttrs }" />
                </FormField>
                <FormField v-slot="f" label="Discount" hint="Taken off every month" :error="errors.discount">
                  <MoneyInput v-model="discount" v-bind="{ ...f, ...discountAttrs }" />
                </FormField>
                <FormField v-slot="f" label="Late fee" hint="Added after the due date" :error="errors.late_fee">
                  <MoneyInput v-model="lateFee" v-bind="{ ...f, ...lateFeeAttrs }" />
                </FormField>
              </div>

              <div class="grid gap-3">
                <div class="flex items-center justify-between gap-2">
                  <h3 class="text-sm font-medium">Other fees</h3>
                  <Button type="button" variant="outline" size="sm" :disabled="feeRows.length >= 20" @click="addFee"><Plus aria-hidden="true" />Add a fee</Button>
                </div>
                <p v-if="feeRows.length === 0" class="text-sm text-muted-foreground">For example transport or computer lab. Only tuition is charged now.</p>
                <div v-for="(row, index) in feeRows" :key="row.key" class="grid items-start gap-3 rounded-lg border p-3 sm:grid-cols-[1fr_9rem_auto]">
                  <FormField v-slot="f" :label="`Fee ${index + 1} name`" :error="errorAt(`additional_fees.${index}.name`)">
                    <Input v-model="row.value.name" v-bind="f" placeholder="e.g. Transport" />
                  </FormField>
                  <FormField v-slot="f" label="Amount" :error="errorAt(`additional_fees.${index}.amount`)">
                    <MoneyInput v-model="row.value.amount" v-bind="f" />
                  </FormField>
                  <div class="flex flex-wrap items-center gap-4 sm:pt-7">
                    <label class="flex items-center gap-2 text-sm"><Switch v-model="row.value.active" />Charge it</label>
                    <label class="flex items-center gap-2 text-sm"><Switch v-model="row.value.one_time" />Once only</label>
                    <Button type="button" variant="ghost" size="icon-sm" :aria-label="`Remove ${row.value.name || `fee ${index + 1}`}`" @click="removeFee(index)"><Trash2 aria-hidden="true" /></Button>
                  </div>
                </div>
              </div>

              <dl class="grid gap-1 rounded-lg bg-muted/50 p-4 text-sm" aria-live="polite">
                <div class="flex justify-between"><dt class="text-muted-foreground">Tuition</dt><dd class="tabular-nums">{{ formatMoney(feeTotals.tuition) }}</dd></div>
                <div v-if="feeTotals.extra" class="flex justify-between"><dt class="text-muted-foreground">Other fees charged</dt><dd class="tabular-nums">{{ formatMoney(feeTotals.extra) }}</dd></div>
                <div v-if="Number(values.discount ?? 0)" class="flex justify-between"><dt class="text-muted-foreground">Discount</dt><dd class="tabular-nums">−{{ formatMoney(Number(values.discount)) }}</dd></div>
                <div class="mt-1 flex justify-between border-t pt-2 font-semibold"><dt>Monthly total</dt><dd class="tabular-nums">{{ formatMoney(feeTotals.net) }}</dd></div>
              </dl>
            </CardContent>
          </Card>
        </div>

        <div class="grid content-start gap-6">
          <Card>
            <CardHeader title="Photo" />
            <CardContent>
              <PhotoPicker v-model:file="photo" v-model:remove="removeCurrentPhoto" :name="name ?? ''" :current-url="student?.photo_url ?? null" :error="photoError" />
            </CardContent>
          </Card>

          <Card>
            <CardHeader title="Class and admission" />
            <CardContent class="grid gap-4">
              <div class="grid grid-cols-2 gap-4">
                <FormField v-slot="f" label="Class" required :error="errors.class_id">
                  <Select v-model="classId" v-bind="f" :options="classOptions" placeholder="Choose" :disabled="!mayChangeClass" :invalid="!!errors.class_id" />
                </FormField>
                <FormField v-slot="f" label="Section" required :error="errors.section_id">
                  <Select v-model="sectionId" v-bind="f" :options="sectionOptions" placeholder="Choose" :disabled="!mayChangeClass || !classId" :invalid="!!errors.section_id" />
                </FormField>
              </div>
              <p v-if="editing && !mayChangeClass" class="-mt-2 text-xs text-muted-foreground">You may not change the class. Ask an administrator if it is wrong.</p>
              <p v-else-if="classChanged" class="-mt-2 text-xs text-muted-foreground">The class changes for session {{ auth.academicSession?.title }}. The GR number stays the same.</p>

              <FormField
                v-if="!editing"
                v-slot="f"
                label="GR number"
                required
                :error="errors.gr_number"
                :hint="fullGr ? `The full GR number will be ${fullGr}. It stays the same if the class changes later.` : 'Choose the class and section to see the full GR number.'"
              >
                <Input v-model="grNumber" v-bind="{ ...f, ...grNumberAttrs }" inputmode="numeric" maxlength="20" placeholder="e.g. 15" />
              </FormField>
              <FormField v-else v-slot="f" label="GR number" required :error="errors.gr_no" hint="Set at admission. Change it only to correct a mistake.">
                <Input v-model="grNo" v-bind="{ ...f, ...grNoAttrs }" maxlength="64" />
              </FormField>

              <div class="grid grid-cols-2 gap-4">
                <FormField v-slot="f" label="Admitted on" required :error="errors.date_of_admission">
                  <DateInput v-model="dateOfAdmission" v-bind="{ ...f, ...dateOfAdmissionAttrs }" :max="today" />
                </FormField>
                <FormField v-slot="f" label="Enrolled on" required :error="errors.date_of_enrolled">
                  <DateInput v-model="dateOfEnrolled" v-bind="{ ...f, ...dateOfEnrolledAttrs }" />
                </FormField>
              </div>
              <FormField v-slot="f" label="Receipt no." :error="errors.receipt_no">
                <Input v-model="receiptNo" v-bind="{ ...f, ...receiptNoAttrs }" maxlength="11" />
              </FormField>
              <FormField v-slot="f" label="Sought admission in" hint="The class the parents asked for" :error="errors.seeking_class">
                <Input v-model="seekingClass" v-bind="{ ...f, ...seekingClassAttrs }" maxlength="32" />
              </FormField>
              <FormField v-slot="f" label="Previous school" :error="errors.last_school">
                <Input v-model="lastSchool" v-bind="{ ...f, ...lastSchoolAttrs }" />
              </FormField>
            </CardContent>
          </Card>
        </div>
      </div>

      <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8 print:hidden">
        <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p v-if="Object.keys(errors).length" class="mr-auto text-sm font-medium text-danger" role="status">Some fields need attention.</p>
          <Button as-child variant="outline"><RouterLink :to="cancelTarget">Cancel</RouterLink></Button>
          <Button type="submit" :loading="submitting" :disabled="schoolFull || needsEnquiry">
            <Save v-if="!submitting" aria-hidden="true" />{{ editing ? 'Save changes' : 'Admit student' }}
          </Button>
        </div>
      </div>
    </form>

    <GuardianFormDialog v-model:open="guardianOpen" @added="onGuardianAdded" />
  </div>
</template>
