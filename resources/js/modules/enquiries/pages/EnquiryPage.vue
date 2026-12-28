<script setup lang="ts">
import { GraduationCap, Mail, Pencil, Phone, RefreshCw, Trash2, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Alert, Badge, Button, Card, CardContent, CardHeader, Skeleton } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { admitPermissions, getEnquiry } from '../api'
import EnquiryFormDialog from '../components/EnquiryFormDialog.vue'
import { useDeleteEnquiry } from '../composables'
import type { Enquiry } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const props = defineProps<{ id: number }>()
const auth = useAuthStore()
const router = useRouter()
const enquiry = ref<Enquiry | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const editOpen = ref(false)
const removeEnquiry = useDeleteEnquiry()

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    enquiry.value = await getEnquiry(props.id)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

useHead({ title: computed(() => (enquiry.value ? `${enquiry.value.name} · Enquiries` : 'Admission enquiry')) })

const details = computed(() => {
  const e = enquiry.value
  if (!e) return []
  return [
    { label: "Father's name", value: e.father_name },
    { label: 'Gender', value: e.gender },
    { label: 'Class wanted', value: e.class?.name },
    { label: 'Class asked for', value: e.seeking_class },
    { label: 'Date of birth', value: formatDate(e.date_of_birth) },
    { label: 'Place of birth', value: e.place_of_birth },
    { label: 'Religion', value: e.religion },
    { label: 'Previous school', value: e.last_school },
    { label: 'Address', value: e.address, wide: true },
  ]
})

async function onDelete(): Promise<void> {
  if (enquiry.value && (await removeEnquiry(enquiry.value))) router.replace({ name: 'enquiries' })
}
</script>

<template>
  <div>
    <div v-if="loading && !enquiry" class="grid gap-6" aria-busy="true" aria-label="Loading the enquiry">
      <Skeleton class="h-28 rounded-lg" /><Skeleton class="h-64 rounded-lg" />
    </div>

    <Card v-else-if="error && !enquiry">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'Enquiry not found' : 'The enquiry could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'enquiries' }">Back to enquiries</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="enquiry">
      <Breadcrumbs :items="[{ label: 'Admission enquiries', to: { name: 'enquiries' } }, { label: enquiry.name }]" />

      <Card class="mb-6">
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-2xl font-semibold tracking-tight">{{ enquiry.name }}</h1>
              <Badge v-if="enquiry.student" tone="success">Admitted</Badge>
              <Badge v-else>Not admitted yet</Badge>
            </div>
            <p class="mt-1 text-sm text-muted-foreground">Visited on {{ formatDate(enquiry.date_of_visiting) || 'an unknown date' }}</p>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
              <a v-if="enquiry.phone" :href="`tel:${cleanPhone(enquiry.phone)}`" class="inline-flex items-center gap-1.5 hover:underline"><Phone class="size-3.5" aria-hidden="true" />{{ formatPhone(enquiry.phone) }}</a>
              <a v-if="enquiry.email" :href="`mailto:${enquiry.email}`" class="inline-flex items-center gap-1.5 hover:underline"><Mail class="size-3.5" aria-hidden="true" />{{ enquiry.email }}</a>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button v-if="auth.can('visitors.edit')" variant="outline" size="sm" @click="editOpen = true"><Pencil aria-hidden="true" />Edit</Button>
            <Button v-if="auth.can('visitors.delete')" variant="outline" size="sm" class="text-danger" @click="onDelete"><Trash2 aria-hidden="true" />Delete</Button>
            <Button v-if="!enquiry.student && auth.can(admitPermissions)" as-child size="sm">
              <RouterLink :to="{ name: 'student-new', query: { enquiry: enquiry.id } }"><GraduationCap aria-hidden="true" />Admit {{ enquiry.name }}</RouterLink>
            </Button>
          </div>
        </div>
      </Card>

      <Alert v-if="enquiry.student" tone="success" title="Admitted" class="mb-6">
        <p>
          <RouterLink v-if="auth.can('students.profile')" :to="{ name: 'student', params: { id: enquiry.student.id } }" class="font-medium underline">{{ enquiry.student.name }}</RouterLink>
          <template v-else>{{ enquiry.student.name }}</template>
          was admitted from this enquiry.
        </p>
      </Alert>

      <div class="grid gap-6 lg:grid-cols-3">
        <Card class="lg:col-span-2">
          <CardHeader title="Details" />
          <CardContent>
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
              <div v-for="item in details" :key="item.label" :class="item.wide && 'sm:col-span-2'">
                <dt class="text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-0.5 font-medium break-words">{{ item.value || '–' }}</dd>
              </div>
            </dl>
          </CardContent>
        </Card>
        <Card class="content-start">
          <CardHeader title="Notes" />
          <CardContent>
            <p class="text-sm whitespace-pre-line">{{ enquiry.remarks || 'No notes yet.' }}</p>
          </CardContent>
        </Card>
      </div>

      <EnquiryFormDialog v-if="auth.can('visitors.edit')" v-model:open="editOpen" :enquiry="enquiry" @saved="(saved) => (enquiry = saved)" />
    </template>
  </div>
</template>
