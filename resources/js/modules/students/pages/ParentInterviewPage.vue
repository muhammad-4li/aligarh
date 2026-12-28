<script setup lang="ts">
import { Printer, RefreshCw, Save, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, CardHeader, ChoiceGroup, Input, Select, Skeleton, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { getInterview, saveInterview } from '../api'
import type { ParentInterview, ParentInterviewInput } from '../types'
import ParentInterviewPrint from '../components/ParentInterviewPrint.vue'

const props = defineProps<{ studentId: number }>()
const auth = useAuthStore()
const confirm = useConfirm()

const interview = ref<ParentInterview | null>(null)
const form = ref<ParentInterviewInput | null>(null)
const income = ref<string | null>(null)
const savedSnapshot = ref('')
const loading = ref(true)
const saving = ref(false)
const loadError = ref<ApiError | null>(null)
const errors = ref<Record<string, string>>({})
const canEdit = computed(() => auth.can('students.interview.update.create'))

useHead({ title: computed(() => (interview.value ? `Parent interview · ${interview.value.student.name}` : 'Parent interview')) })

function take(data: ParentInterview): void {
  interview.value = data
  form.value = {
    father_qualification: data.father_qualification, mother_qualification: data.mother_qualification,
    father_occupation: data.father_occupation, mother_occupation: data.mother_occupation,
    other_job_father: data.other_job_father, other_job_mother: data.other_job_mother,
    monthly_income: data.monthly_income, family_structure: data.family_structure, parents_living: data.parents_living,
    boys: data.boys, girls: data.girls,
    questions: data.questions.map((row) => ({ ...row })),
    questions_montessori: data.questions_montessori.map((row) => ({ ...row })),
    remarks: data.remarks,
  }
  income.value = data.monthly_income === null ? null : String(data.monthly_income)
  savedSnapshot.value = snapshot()
}

function snapshot(): string {
  return JSON.stringify([form.value, income.value])
}

async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    take(await getInterview(props.studentId))
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

// Select items cannot be empty, so "none" stands for "not asked".
const NONE = 'none'
const options = (list: string[] | undefined) => [{ value: NONE, label: 'Not asked' }, ...(list ?? []).map((item) => ({ value: item, label: item }))]
const qualificationOptions = computed(() => options(interview.value?.options.qualifications))
const familyOptions = computed(() => options(interview.value?.options.family_structures).map((item) => (item.value === 'Join' ? { ...item, label: 'Joint family' } : item.value === 'Single' ? { ...item, label: 'Single family' } : item)))
const livingOptions = computed(() => options(interview.value?.options.parents_living))
const yesNo = [{ value: NONE, label: 'Not asked' }, { value: 'Yes', label: 'Yes' }, { value: 'No', label: 'No' }]

type ChoiceKey = 'father_qualification' | 'mother_qualification' | 'family_structure' | 'parents_living'
const choice = (key: ChoiceKey) => computed({
  get: () => form.value?.[key] ?? NONE,
  set: (value: string) => form.value && (form.value[key] = value === NONE ? null : value),
})
const fatherQualification = choice('father_qualification')
const motherQualification = choice('mother_qualification')
const familyStructure = choice('family_structure')
const parentsLiving = choice('parents_living')

async function save(): Promise<void> {
  if (!form.value) return
  errors.value = {}
  saving.value = true
  try {
    take(await saveInterview(props.studentId, { ...form.value, monthly_income: income.value ? Number(income.value) : null }))
    toast.success('The parent interview is saved.')
  } catch (failure) {
    const error = toApiError(failure)
    if (error.isValidation) errors.value = error.fields as Record<string, string>
    else toast.error(error.message)
  } finally {
    saving.value = false
  }
}

function print(): void {
  window.print()
}

onBeforeRouteLeave(async () => {
  if (!canEdit.value || !form.value || snapshot() === savedSnapshot.value) return true
  return confirm({ title: 'Leave without saving?', description: 'The answers you typed will be lost.', confirmLabel: 'Leave', cancelLabel: 'Keep editing', danger: true })
})
</script>

<template>
  <div>
    <div v-if="loading" class="grid gap-6" aria-busy="true" aria-label="Loading the interview">
      <Skeleton class="h-16 rounded-lg" /><Skeleton class="h-96 rounded-lg" />
    </div>

    <Card v-else-if="loadError">
      <EmptyState :icon="TriangleAlert" :title="loadError.status === 404 ? 'Student not found' : 'The interview could not be loaded'" :description="loadError.message">
        <Button v-if="loadError.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'students' }">Back to students</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="interview && form">
      <PageHeader class="print:hidden" :title="`Parent interview: ${interview.student.name}`" :description="interview.saved ? undefined : 'Nothing recorded yet. Fill in what the parents tell you; anything not asked can stay empty.'">
        <template #breadcrumbs>
          <div class="print:hidden">
            <Breadcrumbs :items="[{ label: 'Students', to: { name: 'students' } }, { label: interview.student.name, to: { name: 'student', params: { id: interview.student.id } } }, { label: 'Parent interview' }]" />
          </div>
        </template>
        <template #actions>
          <div class="flex gap-2 print:hidden">
            <Badge v-if="!interview.saved" tone="warning">Not recorded yet</Badge>
            <Button variant="outline" @click="print"><Printer aria-hidden="true" />Print</Button>
            <Button v-if="canEdit" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save interview</Button>
          </div>
        </template>
      </PageHeader>

      <ParentInterviewPrint :form="form" :student="interview.student" />
      <fieldset :disabled="!canEdit" class="grid gap-6 print:hidden">
        <Card>
          <CardHeader title="Parents" />
          <CardContent class="grid gap-4 sm:grid-cols-2">
            <FormField v-slot="f" label="Father's education" :error="errors.father_qualification">
              <Select v-model="fatherQualification" v-bind="f" :options="qualificationOptions" :disabled="!canEdit" />
            </FormField>
            <FormField v-slot="f" label="Mother's education" :error="errors.mother_qualification">
              <Select v-model="motherQualification" v-bind="f" :options="qualificationOptions" :disabled="!canEdit" />
            </FormField>
            <FormField v-slot="f" label="Father's work" :error="errors.father_occupation">
              <Input v-model="form.father_occupation" v-bind="f" />
            </FormField>
            <FormField v-slot="f" label="Mother's work" :error="errors.mother_occupation">
              <Input v-model="form.mother_occupation" v-bind="f" />
            </FormField>
            <FormField v-slot="f" label="Father's other job" :error="errors.other_job_father">
              <Input v-model="form.other_job_father" v-bind="f" />
            </FormField>
            <FormField v-slot="f" label="Mother's other job" :error="errors.other_job_mother">
              <Input v-model="form.other_job_mother" v-bind="f" />
            </FormField>
            <FormField v-slot="f" label="Family income each month" :error="errors.monthly_income">
              <MoneyInput v-model="income" v-bind="f" />
            </FormField>
          </CardContent>
        </Card>

        <Card>
          <CardHeader title="Family" />
          <CardContent class="grid gap-4 sm:grid-cols-2">
            <FormField v-slot="f" label="Family structure" :error="errors.family_structure">
              <Select v-model="familyStructure" v-bind="f" :options="familyOptions" :disabled="!canEdit" />
            </FormField>
            <FormField v-slot="f" label="Parents" :error="errors.parents_living">
              <Select v-model="parentsLiving" v-bind="f" :options="livingOptions" :disabled="!canEdit" />
            </FormField>
            <FormField v-slot="f" label="Sons in the family" :error="errors.boys">
              <Input v-model.number="form.boys" v-bind="f" type="number" min="0" max="30" />
            </FormField>
            <FormField v-slot="f" label="Daughters in the family" :error="errors.girls">
              <Input v-model.number="form.girls" v-bind="f" type="number" min="0" max="30" />
            </FormField>
          </CardContent>
        </Card>

        <Card>
          <CardHeader title="Questions" />
          <CardContent class="grid gap-4">
            <FormField v-for="(row, index) in form.questions" :key="`q${index}`" v-slot="f" :label="row.q" :error="errors[`questions.${index}.a`]">
              <Input v-model="row.a" v-bind="f" />
            </FormField>
          </CardContent>
        </Card>

        <Card>
          <CardHeader title="For Montessori only" description="Skip these for older children." />
          <CardContent class="grid gap-4">
            <template v-for="(row, index) in form.questions_montessori" :key="`m${index}`">
              <FormField v-if="index === 0" v-slot="f" :label="row.q">
                <ChoiceGroup :block="false" v-bind="f" :model-value="row.a || NONE" :options="yesNo" :disabled="!canEdit" @update:model-value="(value) => (row.a = value === NONE ? '' : (value ?? ''))" />
              </FormField>
              <FormField v-else v-slot="f" :label="row.q" :error="errors[`questions_montessori.${index}.a`]">
                <Input v-model="row.a" v-bind="f" />
              </FormField>
            </template>
          </CardContent>
        </Card>

        <Card>
          <CardHeader title="Remarks" />
          <CardContent>
            <FormField v-slot="f" label="Remarks" :error="errors.remarks">
              <Textarea v-model="form.remarks" v-bind="f" rows="4" maxlength="2048" />
            </FormField>
          </CardContent>
        </Card>
      </fieldset>
    </template>
  </div>
</template>
