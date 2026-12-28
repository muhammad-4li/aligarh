<script setup lang="ts">
import {
  Award, IdCard, LogOut, MessagesSquare, Pencil, Phone, Plus, Printer, RefreshCw, TrendingUp, TriangleAlert, UserRound,
} from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Alert, Badge, Button, Card, CardContent, CardHeader, Skeleton } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { classic, getStudent, listInvoices } from '../api'
import AdmissionFormPrint from '../components/AdmissionFormPrint.vue'
import InvoicesCard from '../components/InvoicesCard.vue'
import LeaveSchoolDialog from '../components/LeaveSchoolDialog.vue'
import StudentAvatar from '../components/StudentAvatar.vue'
import StudentFeeDialog from '@/modules/fees/components/StudentFeeDialog.vue'
import type { StudentProfile } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const props = defineProps<{ id: number }>()
const auth = useAuthStore()
const student = ref<StudentProfile | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const leaveOpen = ref(false)
const feeOpen = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    student.value = await getStudent(props.id)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

useHead({ title: computed(() => (student.value ? `${student.value.name} · Students` : 'Student')) })

const placement = computed(() => {
  const s = student.value
  if (!s) return ''
  const parts = [`GR ${s.gr_no}`]
  if (s.class) parts.push(s.section ? `${s.class.name} ${s.section.name}` : s.class.name)
  return parts.join(' · ')
})

const details = computed(() => {
  const s = student.value
  if (!s) return []
  return [
    { label: "Father's name", value: s.father_name },
    { label: 'Gender', value: s.gender },
    { label: 'Date of birth', value: formatDate(s.date_of_birth) },
    { label: 'Place of birth', value: s.place_of_birth },
    { label: 'Religion', value: s.religion },
    { label: 'Phone', value: formatPhone(s.phone), href: s.phone ? `tel:${cleanPhone(s.phone)}` : undefined },
    { label: 'Email', value: s.email, href: s.email ? `mailto:${s.email}` : undefined },
    { label: 'Address', value: s.address, wide: true },
  ]
})

const admission = computed(() => {
  const s = student.value
  if (!s) return []
  return [
    { label: 'Admitted on', value: formatDate(s.date_of_admission) },
    { label: 'Enrolled on', value: formatDate(s.date_of_enrolled) },
    { label: 'Receipt no.', value: s.receipt_no },
    { label: 'Sought admission in', value: s.seeking_class },
    { label: 'Previous school', value: s.last_school, wide: true },
  ]
})

function printForm(): void {
  window.print()
}

function onLeft(updated: StudentProfile): void {
  student.value = updated
}
</script>

<template>
  <div>
    <div v-if="loading && !student" class="grid gap-6" aria-busy="true" aria-label="Loading the student">
      <Skeleton class="h-32 rounded-lg" />
      <div class="grid gap-6 lg:grid-cols-3"><Skeleton class="h-72 rounded-lg lg:col-span-2" /><Skeleton class="h-72 rounded-lg" /></div>
    </div>

    <Card v-else-if="error && !student">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'Student not found' : 'The student could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'students' }">Back to students</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="student">
      <div class="print:hidden">
        <Breadcrumbs :items="[{ label: 'Students', to: { name: 'students' } }, { label: student.name }]" />

        <!-- Header -->
        <Card class="mb-6">
          <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
            <StudentAvatar :name="student.name" :photo-url="student.photo_url" class="size-20 text-xl" />
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight">{{ student.name }}</h1>
                <Badge v-if="student.active" tone="success">Studying</Badge>
                <Badge v-else tone="warning">Left on {{ formatDate(student.date_of_leaving) }}</Badge>
              </div>
              <p class="mt-1 text-sm text-muted-foreground">
                {{ placement }}
              </p>
              <p v-if="!student.active && student.cause_of_leaving" class="mt-1 text-sm text-muted-foreground">Reason: {{ student.cause_of_leaving }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <Button v-if="auth.can('students.edit')" as-child variant="outline" size="sm"><RouterLink :to="{ name: 'student-edit', params: { id: student.id } }"><Pencil aria-hidden="true" />Edit</RouterLink></Button>
              <Button v-if="auth.can('student-performance.index')" as-child variant="outline" size="sm"><RouterLink :to="{ name: 'performance-student', params: { id: student.id } }"><TrendingUp aria-hidden="true" />Performance</RouterLink></Button>
              <Button v-if="auth.can('students.card')" as-child variant="outline" size="sm"><RouterLink :to="{ name: 'student-id-card', params: { id: student.id } }"><IdCard aria-hidden="true" />ID card</RouterLink></Button>
              <Button variant="outline" size="sm" @click="printForm"><Printer aria-hidden="true" />Admission form</Button>
              <Button v-if="student.active && auth.can('students.leave')" variant="outline" size="sm" class="text-danger" @click="leaveOpen = true"><LogOut aria-hidden="true" />Left school</Button>
            </div>
          </div>
        </Card>

        <div class="grid gap-6 lg:grid-cols-3">
          <div class="grid gap-6 lg:col-span-2">
            <Card>
              <CardHeader title="Personal details" />
              <CardContent>
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                  <div v-for="item in details" :key="item.label" :class="item.wide && 'sm:col-span-2'">
                    <dt class="text-muted-foreground">{{ item.label }}</dt>
                    <dd class="mt-0.5 font-medium break-words">
                      <a v-if="item.href && item.value" :href="item.href" class="hover:underline">{{ item.value }}</a>
                      <template v-else>{{ item.value || '–' }}</template>
                    </dd>
                  </div>
                </dl>
              </CardContent>
            </Card>

            <Card>
              <CardHeader title="Admission" />
              <CardContent>
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                  <div v-for="item in admission" :key="item.label" :class="item.wide && 'sm:col-span-2'">
                    <dt class="text-muted-foreground">{{ item.label }}</dt>
                    <dd class="mt-0.5 font-medium">{{ item.value || '–' }}</dd>
                  </div>
                </dl>
              </CardContent>
            </Card>

            <InvoicesCard
              v-if="auth.can('fee.index')"
              :load="() => listInvoices(student!.id)"
              :new-invoice-href="auth.can('fee.create') ? classic.newInvoice(student.id) : undefined"
            />
          </div>

          <div class="grid content-start gap-6">
            <Card>
              <CardHeader title="Guardian" />
              <CardContent>
                <template v-if="student.guardian">
                  <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-navy-50 text-primary dark:bg-navy-800/60"><UserRound class="size-5" aria-hidden="true" /></span>
                    <div class="min-w-0">
                      <RouterLink v-if="auth.can('guardian.profile')" :to="{ name: 'guardian', params: { id: student.guardian.id } }" class="font-medium hover:underline">{{ student.guardian.name }}</RouterLink>
                      <p v-else class="font-medium">{{ student.guardian.name }}</p>
                      <p class="text-sm text-muted-foreground">{{ [student.guardian.relation, student.guardian.profession].filter(Boolean).join(' · ') || '–' }}</p>
                      <a v-if="student.guardian.phone" :href="`tel:${cleanPhone(student.guardian.phone)}`" class="mt-1 inline-flex items-center gap-1.5 text-sm hover:underline"><Phone class="size-3.5" aria-hidden="true" />{{ formatPhone(student.guardian.phone) }}</a>
                    </div>
                  </div>
                  <div v-if="student.guardian.siblings.length" class="mt-5">
                    <p class="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">Brothers and sisters here</p>
                    <ul class="grid gap-2">
                      <li v-for="sibling in student.guardian.siblings" :key="sibling.id" class="flex items-center justify-between gap-2 text-sm">
                        <RouterLink :to="{ name: 'student', params: { id: sibling.id } }" class="truncate font-medium hover:underline">{{ sibling.name }}</RouterLink>
                        <span class="shrink-0 text-muted-foreground">{{ sibling.class ?? '' }}<Badge v-if="!sibling.active" tone="warning" class="ml-1">Left</Badge></span>
                      </li>
                    </ul>
                  </div>
                </template>
                <p v-else class="text-sm text-muted-foreground">No guardian is linked to this student.</p>
              </CardContent>
            </Card>

            <Card v-if="student.fees">
              <CardHeader title="Monthly fee">
                <template v-if="auth.can('fee.update')" #actions>
                  <Button variant="ghost" size="sm" :aria-label="`Change ${student.name}'s monthly fee`" @click="feeOpen = true">Change</Button>
                </template>
              </CardHeader>
              <CardContent>
                <dl class="grid gap-2 text-sm">
                  <div class="flex justify-between"><dt class="text-muted-foreground">Tuition</dt><dd class="tabular-nums">{{ formatMoney(student.fees.tuition_fee) }}</dd></div>
                  <div v-if="Number(student.fees.discount) > 0" class="flex justify-between"><dt class="text-muted-foreground">Discount</dt><dd class="tabular-nums">−{{ formatMoney(student.fees.discount) }}</dd></div>
                  <div v-for="fee in student.fees.additional.filter((f) => f.active)" :key="fee.name" class="flex justify-between">
                    <dt class="text-muted-foreground">{{ fee.name }}<span v-if="fee.one_time"> (once)</span></dt>
                    <dd class="tabular-nums">{{ formatMoney(fee.amount) }}</dd>
                  </div>
                  <div class="mt-1 flex justify-between border-t pt-2 font-semibold"><dt>Monthly total</dt><dd class="tabular-nums">{{ formatMoney(student.fees.monthly_fee) }}</dd></div>
                  <p v-if="Number(student.fees.late_fee) > 0" class="text-xs text-muted-foreground">Late fee after the due date: {{ formatMoney(student.fees.late_fee) }}</p>
                </dl>
              </CardContent>
            </Card>

            <Card v-if="auth.can(['students.certificate.get', 'students.interview.get'])">
              <CardHeader title="Documents" />
              <CardContent class="grid gap-4">
                <div v-if="auth.can('students.certificate.get')">
                  <p class="mb-2 flex items-center gap-1.5 text-sm font-medium"><Award class="size-4 text-muted-foreground" aria-hidden="true" />Certificates</p>
                  <ul v-if="student.certificates.length" class="grid gap-1.5 text-sm">
                    <li v-for="certificate in student.certificates" :key="certificate.id" class="flex items-center justify-between gap-2">
                      <span class="truncate">{{ certificate.title }}</span>
                      <RouterLink :to="{ name: 'certificate', params: { certificateId: certificate.id } }" class="shrink-0 text-primary hover:underline">Open</RouterLink>
                    </li>
                  </ul>
                  <p v-else class="text-sm text-muted-foreground">None yet.</p>
                  <Button v-if="auth.can('students.certificate.create')" as-child variant="ghost" size="sm" class="mt-2 -ml-3"><RouterLink :to="{ name: 'certificate-new', params: { id: student.id } }"><Plus aria-hidden="true" />New certificate</RouterLink></Button>
                </div>
                <div v-if="auth.can('students.interview.get')" class="border-t pt-4">
                  <RouterLink :to="{ name: 'student-interview', params: { id: student.id } }" class="flex items-center gap-1.5 text-sm font-medium text-primary hover:underline">
                    <MessagesSquare class="size-4" aria-hidden="true" />{{ student.has_parent_interview ? 'Parent interview' : 'Record the parent interview' }}
                  </RouterLink>
                </div>
              </CardContent>
            </Card>

            <Alert v-if="!student.active" tone="info" title="This student has left">
              <p>To bring them back, admit them again as a new student.</p>
            </Alert>
          </div>
        </div>
      </div>

      <AdmissionFormPrint :student="student" />
      <LeaveSchoolDialog v-model:open="leaveOpen" :student="student" @saved="onLeft" />
      <StudentFeeDialog v-if="student && auth.can('fee.update')" v-model:open="feeOpen" :student-id="student.id" :student-name="student.name" @saved="load" />
    </template>
  </div>
</template>
