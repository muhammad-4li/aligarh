<script setup lang="ts">
import { Printer, RefreshCw, Save, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, RouterLink, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import RichTextEditor from '@/components/app/RichTextEditor.vue'
import { Button, Card, Input, Select, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { addCertificate, getCertificate, getCertificateTemplates, getStudent, updateCertificate } from '../api'
import type { Certificate, CertificateTemplate, IdName } from '../types'

/** Write a certificate from one of the school's templates (studentId), or open a saved one (certificateId). */
const props = defineProps<{ studentId?: number; certificateId?: number }>()
const auth = useAuthStore()
const router = useRouter()
const confirm = useConfirm()

const certificate = ref<Certificate | null>(null)
const student = ref<IdName | null>(null)
const templates = ref<CertificateTemplate[]>([])
const templateKey = ref<string>()
const title = ref('')
const html = ref('')
const saved = ref({ title: '', html: '' })
const loading = ref(true)
const saving = ref(false)
const loadError = ref<ApiError | null>(null)
const errors = ref<{ title?: string; html?: string }>({})

const isNew = computed(() => props.certificateId === undefined)
const canEdit = computed(() => auth.can('students.certificate.create'))
const dirty = computed(() => title.value !== saved.value.title || html.value !== saved.value.html)

useHead({ title: computed(() => (title.value ? `${title.value} · ${student.value?.name ?? 'Certificate'}` : 'Certificate')) })

async function load(): Promise<void> {
  loading.value = true
  loadError.value = null
  try {
    if (props.certificateId !== undefined) {
      certificate.value = await getCertificate(props.certificateId)
      student.value = certificate.value.student
      title.value = certificate.value.title
      html.value = certificate.value.html
    } else {
      const [profile, list] = await Promise.all([getStudent(props.studentId!), getCertificateTemplates(props.studentId!)])
      student.value = { id: profile.id, name: profile.name }
      templates.value = list
      if (list.length) useTemplate(list[0]!.key)
    }
    saved.value = { title: isNew.value ? '' : title.value, html: isNew.value ? '' : html.value }
  } catch (failure) {
    loadError.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function useTemplate(key: string): void {
  const template = templates.value.find((item) => item.key === key)
  templateKey.value = key
  title.value = template?.title ?? ''
  html.value = template?.html ?? '<p></p>'
}

const templateOptions = computed(() => [...templates.value.map((item) => ({ value: item.key, label: item.title })), { value: 'blank', label: 'Blank page' }])
async function chooseTemplate(key: string | undefined): Promise<void> {
  if (!key || key === templateKey.value) return
  const changed = templates.value.some((item) => item.key === templateKey.value && item.html !== html.value)
  if (changed && !(await confirm({ title: 'Start again from another certificate?', description: 'The changes you made to this one will be lost.', confirmLabel: 'Start again', danger: true }))) return
  useTemplate(key)
}

async function save(): Promise<void> {
  errors.value = {}
  if (!title.value.trim()) errors.value.title = 'Give the certificate a title.'
  if (!html.value.replace(/<[^>]*>|&nbsp;/g, '').trim()) errors.value.html = 'The certificate is empty.'
  if (errors.value.title || errors.value.html) return

  saving.value = true
  try {
    const payload = { title: title.value.trim(), html: html.value }
    const result = isNew.value ? await addCertificate(props.studentId!, payload) : await updateCertificate(props.certificateId!, payload)
    certificate.value = result
    title.value = result.title
    html.value = result.html
    saved.value = { title: result.title, html: result.html }
    toast.success(`The ${result.title.toLowerCase()} is saved.`)
    if (isNew.value) await router.replace({ name: 'certificate', params: { certificateId: result.id } })
  } catch (failure) {
    const error = toApiError(failure)
    if (error.isValidation) errors.value = { title: error.fields.title, html: error.fields.html }
    else toast.error(error.message)
  } finally {
    saving.value = false
  }
}

function print(): void {
  window.print()
}

onBeforeRouteLeave(async () => {
  if (!canEdit.value || !dirty.value || (isNew.value && !saved.value.html && templates.value.some((item) => item.html === html.value))) return true
  return confirm({ title: 'Leave without saving?', description: 'The changes to this certificate will be lost.', confirmLabel: 'Leave', cancelLabel: 'Keep editing', danger: true })
})
</script>

<template>
  <div>
    <div v-if="loading" class="grid gap-6" aria-busy="true" aria-label="Loading the certificate">
      <Skeleton class="h-16 rounded-lg" /><Skeleton class="h-96 rounded-lg" />
    </div>

    <Card v-else-if="loadError">
      <EmptyState :icon="TriangleAlert" :title="loadError.status === 404 ? 'Certificate not found' : 'The certificate could not be loaded'" :description="loadError.message">
        <Button v-if="loadError.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'students' }">Back to students</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else>
      <PageHeader
        class="print:hidden"
        :title="isNew ? 'New certificate' : title || 'Certificate'"
        :description="student ? `For ${student.name}. Edit the text if needed, save it, then print.` : undefined"
      >
        <template #breadcrumbs>
          <Breadcrumbs
            :items="[
              { label: 'Students', to: { name: 'students' } },
              ...(student ? [{ label: student.name, to: { name: 'student', params: { id: student.id } } }] : []),
              { label: isNew ? 'New certificate' : 'Certificate' },
            ]"
          />
        </template>
        <template #actions>
          <Button variant="outline" @click="print"><Printer aria-hidden="true" />Print</Button>
          <Button v-if="canEdit" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />{{ isNew ? 'Save certificate' : 'Save changes' }}</Button>
        </template>
      </PageHeader>

      <div v-if="canEdit" class="mb-4 grid gap-4 sm:grid-cols-2 print:hidden">
        <FormField v-if="isNew" v-slot="f" label="Start from">
          <Select v-bind="f" :model-value="templateKey" :options="templateOptions" @update:model-value="chooseTemplate" />
        </FormField>
        <FormField v-slot="f" label="Title" required :error="errors.title">
          <Input v-model="title" v-bind="f" maxlength="255" />
        </FormField>
      </div>

      <p v-if="errors.html" class="mb-2 text-sm font-medium text-danger print:hidden" role="alert">{{ errors.html }}</p>
      <RichTextEditor v-model="html" :label="title || 'Certificate'" :readonly="!canEdit" />
    </template>
  </div>
</template>
