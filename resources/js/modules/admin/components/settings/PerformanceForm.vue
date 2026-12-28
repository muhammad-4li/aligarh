<script setup lang="ts">
import { RefreshCw, Save, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, Card, CardContent, CardHeader, Input, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { getPerformanceRules, savePerformanceRules } from '@/modules/performance/api'
import type { PerformanceRules, PerformanceRulesInput } from '@/modules/performance/types'

/** The weights and limits of the performance reports. Each set of shares adds up to 100. */
defineProps<{ canSave: boolean }>()
const emit = defineEmits<{ dirty: [dirty: boolean] }>()

interface Field { key: string; label: string; hint?: string }
interface Group { key: keyof PerformanceRulesInput; title: string; description: string; share?: boolean; fields: Field[] }
const groups: Group[] = [
  { key: 'student_weights', title: 'Student score', description: 'How much each part counts, in percent. A part with no data is left out.', share: true, fields: [{ key: 'exams', label: 'Exams' }, { key: 'quizzes', label: 'Quizzes' }, { key: 'attendance', label: 'Attendance' }, { key: 'reviews', label: 'Teacher ratings' }] },
  { key: 'subject_weights', title: 'Score in one subject', description: 'How much each part counts, in percent.', share: true, fields: [{ key: 'exams', label: 'Exams' }, { key: 'quizzes', label: 'Quizzes' }] },
  { key: 'teacher_weights', title: 'Teacher score', description: 'Results compare each subject with the same class in other subjects. Records are marks entered, quizzes held and monthly ratings.', share: true, fields: [{ key: 'appraisal', label: 'Appraisal' }, { key: 'attendance', label: 'Attendance' }, { key: 'results', label: 'Results' }, { key: 'records', label: 'Records kept' }] },
  { key: 'employee_weights', title: 'Employee score', description: 'How much each part counts, in percent.', share: true, fields: [{ key: 'appraisal', label: 'Appraisal' }, { key: 'attendance', label: 'Attendance' }] },
  { key: 'bands', title: 'Results', description: 'The lowest score of each. Anything lower is "Needs support".', fields: [{ key: 'excellent', label: 'Excellent from' }, { key: 'good', label: 'Good from' }, { key: 'satisfactory', label: 'Satisfactory from' }] },
  { key: 'subjects', title: 'Strong and weak subjects', description: 'When the reports call a subject strong, or say it needs work.', fields: [{ key: 'strong', label: 'Strong from' }, { key: 'weak', label: 'Needs work under' }, { key: 'below_class', label: 'Points under the class' }, { key: 'drop', label: 'Points lost since the last exam' }] },
  { key: 'attendance', title: 'Attendance', description: 'In percent of the days marked.', fields: [{ key: 'good', label: 'Very regular from' }, { key: 'low', label: 'Low under' }] },
]

type Form = Record<string, Record<string, string | number>>
const form = ref<Form | null>(null)
const snapshot = ref('')
const loading = ref(true)
const loadError = ref<ApiError | null>(null)
const errors = ref<Record<string, string>>({})
const saving = ref(false)
function fill(rules: PerformanceRules): void {
  form.value = Object.fromEntries(groups.map((group) => [group.key, Object.fromEntries(group.fields.map((field) => [field.key, (rules[group.key] as Record<string, number>)[field.key]!]))]))
  snapshot.value = JSON.stringify(form.value)
  errors.value = {}
}
async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    fill(await getPerformanceRules())
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
const dirty = computed(() => !!form.value && JSON.stringify(form.value) !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })
const sum = (group: Group) => group.fields.reduce((total, field) => total + (Number(form.value?.[group.key]?.[field.key]) || 0), 0)
function set(group: Group, field: Field, value: string | number | null | undefined): void {
  if (!form.value) return
  form.value[group.key]![field.key] = value === '' || value === null || value === undefined ? '' : Number(value)
}

async function save(): Promise<void> {
  if (!form.value) return
  saving.value = true
  errors.value = {}
  try {
    fill(await savePerformanceRules(form.value as unknown as PerformanceRulesInput))
    toast.success('The reports now use these rules.')
  } catch (failure) {
    const error = toApiError(failure)
    errors.value = error.fields
    toast.error(error.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
  <Card v-else-if="loadError">
    <EmptyState :icon="TriangleAlert" title="The rules could not be loaded" :description="loadError.message"><Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button></EmptyState>
  </Card>
  <Card v-else-if="form">
    <CardHeader title="Performance reports" description="How the reports work out scores and choose their remarks. Changes count for every report from now on, past sessions too." />
    <CardContent class="grid gap-7">
      <fieldset v-for="group in groups" :key="group.key" :disabled="!canSave">
        <legend class="text-sm font-semibold">{{ group.title }}</legend>
        <p class="mt-0.5 text-sm text-muted-foreground">{{ group.description }}</p>
        <div class="mt-3 grid grid-cols-2 gap-4 lg:grid-cols-4">
          <FormField v-for="field in group.fields" :key="field.key" v-slot="f" :label="field.label" :error="errors[`${group.key}.${field.key}`]">
            <Input v-bind="f" type="number" min="0" max="100" step="1" inputmode="numeric" :model-value="form[group.key]![field.key]" @update:model-value="(value) => set(group, field, value)" />
          </FormField>
        </div>
        <p v-if="group.share" class="mt-2 text-xs" :class="sum(group) === 100 ? 'text-muted-foreground' : 'text-danger'" role="status">{{ sum(group) === 100 ? 'Adds up to 100.' : `Adds up to ${sum(group)}. It must be 100.` }}</p>
      </fieldset>
      <div v-if="canSave" class="flex justify-end"><Button :loading="saving" :disabled="!dirty || groups.some((group) => group.share && sum(group) !== 100)" @click="save"><Save v-if="!saving" aria-hidden="true" />Save rules</Button></div>
    </CardContent>
  </Card>
</template>
