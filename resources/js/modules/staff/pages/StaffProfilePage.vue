<script setup lang="ts">
import { KeyRound, Mail, Pencil, Phone, RefreshCw, Star, TrendingUp, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Badge, Button, Card, CardContent, CardHeader, Skeleton } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import AppraisalDialog from '@/modules/performance/components/AppraisalDialog.vue'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { getStaff } from '../api'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'
import { cleanPhone, formatCnic, formatPhone } from '@/lib/contact'

const props = defineProps<{ kind: StaffKind; id: number }>()
const config = computed(() => staffKinds[props.kind])
const auth = useAuthStore()
const person = ref<StaffMember | null>(null)
const appraising = ref(false)
const loading = ref(true)
const error = ref<ApiError | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    person.value = await getStaff(config.value, props.id)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })
useHead({ title: computed(() => (person.value ? `${person.value.name} · ${config.value.many}` : config.value.many)) })

const job = computed(() => (props.kind === 'teacher' ? person.value?.subject : person.value?.role))
const details = computed(() => {
  const s = person.value
  if (!s) return []
  return [
    ...(props.kind === 'teacher' ? [{ label: "Father's name", value: s.father_name }, { label: "Husband's name", value: s.husband_name }] : []),
    { label: 'Gender', value: s.gender },
    { label: 'Date of birth', value: formatDate(s.date_of_birth) },
    { label: 'Religion', value: s.religion },
    { label: 'ID card no.', value: formatCnic(s.id_card) },
    { label: 'Qualification', value: s.qualification },
    { label: 'Joined on', value: formatDate(s.date_of_joining) },
    { label: 'Monthly salary', value: s.salary !== undefined ? formatMoney(s.salary) : null },
    { label: 'Address', value: s.address, wide: true },
  ]
})
const teaches = computed(() => {
  const t = person.value?.teaches
  if (!t) return []
  return [
    { label: 'Class teacher of', items: t.classes },
    { label: 'Section teacher of', items: t.sections },
    { label: 'Teaches', items: t.subjects },
  ].filter((group) => group.items.length)
})
</script>

<template>
  <div>
    <div v-if="loading && !person" class="grid gap-6" aria-busy="true"><Skeleton class="h-28 rounded-lg" /><Skeleton class="h-64 rounded-lg" /></div>

    <Card v-else-if="error && !person">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? `This ${config.one} was not found` : 'The details could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: config.path }">Back to {{ config.many.toLowerCase() }}</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="person">
      <Breadcrumbs :items="[{ label: config.many, to: { name: config.path } }, { label: person.name }]" />
      <Card class="mb-6">
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
          <StudentAvatar :name="person.name" :photo-url="person.photo_url" class="size-20 text-xl" />
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-2xl font-semibold tracking-tight">{{ person.name }}</h1>
              <Badge v-if="person.has_login" :tone="person.login_active ? 'success' : 'warning'"><KeyRound class="size-3" aria-hidden="true" />{{ person.login_active ? 'Can sign in' : 'Login turned off' }}</Badge>
            </div>
            <p class="mt-1 text-sm text-muted-foreground">{{ job || (kind === 'teacher' ? 'Teacher' : 'Employee') }}</p>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
              <a v-if="person.phone" :href="`tel:${cleanPhone(person.phone)}`" class="inline-flex items-center gap-1.5 hover:underline"><Phone class="size-3.5" aria-hidden="true" />{{ formatPhone(person.phone) }}</a>
              <a v-if="person.email" :href="`mailto:${person.email}`" class="inline-flex items-center gap-1.5 hover:underline"><Mail class="size-3.5" aria-hidden="true" />{{ person.email }}</a>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button v-if="auth.can('staff-performance.index')" as-child variant="outline" size="sm"><RouterLink :to="{ name: `performance-${kind}`, params: { id: person.id } }"><TrendingUp aria-hidden="true" />Performance</RouterLink></Button>
            <Button v-if="auth.can('staff-appraisals.make')" variant="outline" size="sm" @click="appraising = true"><Star aria-hidden="true" />Appraise</Button>
            <Button v-if="auth.can(`${config.permission}.edit`)" as-child variant="outline" size="sm">
              <RouterLink :to="{ name: `${kind}-edit`, params: { id: person.id } }"><Pencil aria-hidden="true" />Edit</RouterLink>
            </Button>
          </div>
        </div>
      </Card>

      <div class="grid gap-6 lg:grid-cols-3">
        <Card :class="teaches.length ? 'lg:col-span-2' : 'lg:col-span-3'">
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
        <Card v-if="teaches.length" class="content-start">
          <CardHeader title="Classes and subjects" />
          <CardContent class="grid gap-4">
            <div v-for="group in teaches" :key="group.label">
              <p class="mb-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">{{ group.label }}</p>
              <div class="flex flex-wrap gap-1.5"><Badge v-for="item in group.items" :key="item.id">{{ item.name }}</Badge></div>
            </div>
          </CardContent>
        </Card>
      </div>
      <AppraisalDialog v-if="auth.can('staff-appraisals.make')" v-model:open="appraising" :kind="kind" :person-id="person.id" :name="person.name" />
    </template>
  </div>
</template>
