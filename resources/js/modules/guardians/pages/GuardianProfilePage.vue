<script setup lang="ts">
import { GraduationCap, Mail, Pencil, Phone, Plus, Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Avatar, Badge, Button, Card, CardContent, CardHeader, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { printLinks } from '@/modules/fees/api'
import InvoicesCard from '@/modules/students/components/InvoicesCard.vue'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { useAuthStore } from '@/stores/auth'
import { getGuardian, listGuardianInvoices } from '../api'
import GuardianFormDialog from '../components/GuardianFormDialog.vue'
import type { Guardian } from '../types'
import { cleanPhone, formatPhone } from '@/lib/contact'

const props = defineProps<{ id: number }>()
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const guardian = ref<Guardian | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const editOpen = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    guardian.value = await getGuardian(props.id)
    // "Edit details" in the guardians list opens the form straight away.
    if (route.query.edit && auth.can('guardian.edit')) {
      editOpen.value = true
      router.replace({ query: {} })
    }
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

useHead({ title: computed(() => (guardian.value ? `${guardian.value.name} · Guardians` : 'Guardian')) })

const studying = computed(() => guardian.value?.children.filter((child) => child.active) ?? [])
const left = computed(() => guardian.value?.children.filter((child) => !child.active) ?? [])
const details = computed(() => {
  const g = guardian.value
  if (!g) return []
  return [
    { label: 'Occupation', value: g.profession },
    { label: 'Monthly income', value: g.income ? formatMoney(g.income) : null },
    { label: 'Address', value: g.address, wide: true },
  ]
})

function placement(child: Guardian['children'][number]): string {
  const where = child.class ? (child.section ? `${child.class.name} ${child.section.name}` : child.class.name) : null
  return [child.gr_no ? `GR ${child.gr_no}` : null, where].filter(Boolean).join(' · ')
}
</script>

<template>
  <div>
    <div v-if="loading && !guardian" class="grid gap-6" aria-busy="true" aria-label="Loading the guardian">
      <Skeleton class="h-28 rounded-lg" />
      <div class="grid gap-6 lg:grid-cols-3"><Skeleton class="h-64 rounded-lg lg:col-span-2" /><Skeleton class="h-64 rounded-lg" /></div>
    </div>

    <Card v-else-if="error && !guardian">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'Guardian not found' : 'The guardian could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'guardians' }">Back to guardians</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="guardian">
      <Breadcrumbs :items="[{ label: 'Guardians', to: { name: 'guardians' } }, { label: guardian.name }]" />

      <Card class="mb-6">
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
          <Avatar :name="guardian.name" class="size-16 text-lg" />
          <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ guardian.name }}</h1>
            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
              <a v-if="guardian.phone" :href="`tel:${cleanPhone(guardian.phone)}`" class="inline-flex items-center gap-1.5 hover:underline"><Phone class="size-3.5" aria-hidden="true" />{{ formatPhone(guardian.phone) }}</a>
              <a v-if="guardian.email" :href="`mailto:${guardian.email}`" class="inline-flex items-center gap-1.5 hover:underline"><Mail class="size-3.5" aria-hidden="true" />{{ guardian.email }}</a>
              <span v-if="!guardian.phone && !guardian.email">No phone or email saved</span>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button v-if="auth.can('guardian.edit')" variant="outline" size="sm" @click="editOpen = true"><Pencil aria-hidden="true" />Edit</Button>
            <Button v-if="auth.can('students.add')" as-child size="sm">
              <RouterLink :to="{ name: 'student-new', query: { guardian: guardian.id } }"><Plus aria-hidden="true" />Admit a child</RouterLink>
            </Button>
          </div>
        </div>
      </Card>

      <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid content-start gap-6 lg:col-span-2">
          <Card>
            <CardHeader title="Children" :description="`${studying.length} studying${left.length ? `, ${left.length} left` : ''}`" />
            <EmptyState v-if="guardian.children.length === 0" :icon="GraduationCap" title="No children admitted yet" />
            <ul v-else class="mt-2 divide-y">
              <li v-for="child in guardian.children" :key="child.id" class="flex items-center gap-3 px-5 py-3">
                <StudentAvatar :name="child.name" :photo-url="child.photo_url" />
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <RouterLink v-if="auth.can('students.profile')" :to="{ name: 'student', params: { id: child.id } }" class="truncate font-medium hover:underline">{{ child.name }}</RouterLink>
                    <span v-else class="truncate font-medium">{{ child.name }}</span>
                    <Badge v-if="!child.active" tone="warning">Left</Badge>
                  </div>
                  <p class="truncate text-xs text-muted-foreground">{{ placement(child) }}<template v-if="child.relation"> · {{ child.relation }}</template></p>
                </div>
                <span v-if="child.monthly_fee && child.active" class="shrink-0 text-sm tabular-nums text-muted-foreground">{{ formatMoney(child.monthly_fee) }}/month</span>
              </li>
            </ul>
            <div v-if="guardian.monthly_fee_total && studying.length > 1" class="flex justify-between border-t px-5 py-3 text-sm font-semibold">
              <span>Family total each month</span><span class="tabular-nums">{{ formatMoney(guardian.monthly_fee_total) }}</span>
            </div>
          </Card>

          <InvoicesCard v-if="auth.can('fee.index')" :load="() => listGuardianInvoices(guardian!.id)" show-student>
            <template v-if="auth.can('fee.group.chalan.print') && studying.length > 1" #actions>
              <Button as="a" :href="printLinks.familyChallan(guardian.id)" target="_blank" rel="noopener" variant="outline" size="sm"><Printer aria-hidden="true" />Family Fee Voucher</Button>
            </template>
          </InvoicesCard>
        </div>

        <Card class="content-start">
          <CardHeader title="Details" />
          <CardContent>
            <dl class="grid gap-4 text-sm">
              <div v-for="item in details" :key="item.label">
                <dt class="text-muted-foreground">{{ item.label }}</dt>
                <dd class="mt-0.5 font-medium break-words">{{ item.value || '–' }}</dd>
              </div>
            </dl>
          </CardContent>
        </Card>
      </div>

      <GuardianFormDialog v-if="auth.can('guardian.edit')" v-model:open="editOpen" :guardian="guardian" @saved="(saved) => (guardian = saved)" />
    </template>
  </div>
</template>
