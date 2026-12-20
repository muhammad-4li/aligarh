<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { CircleAlert, FilePlus2, RefreshCw } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Alert, Button, Card, CardContent, CardHeader, Combobox, Label, Skeleton } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { listPeople } from '@/modules/attendance/api'
import type { PersonOption } from '@/modules/attendance/types'
import { createInvoice, previewInvoice } from '../api'
import MonthPicker from '../components/MonthPicker.vue'
import type { NewInvoicePreview } from '../types'

/**
 * Make an invoice for one student. The amounts come from the server for the chosen months, so they match
 * what is saved: tuition and other fees, discount, arrears from the last invoice, and the late fee.
 */
useHead({ title: 'New invoice' })
const route = useRoute()
const router = useRouter()
const today = dayjs().format('YYYY-MM-DD')

const students = ref<PersonOption[]>([])
onMounted(async () => (students.value = await listPeople('student').catch(() => [])))
const studentOptions = computed(() => students.value.map((item) => ({ value: item.id, label: item.detail ? `${item.name} (${item.detail})` : item.name })))
const studentId = computed({
  get: () => (typeof route.query.student === 'string' && /^\d+$/.test(route.query.student) ? Number(route.query.student) : undefined),
  set: (id: number | undefined) => router.replace({ query: id ? { student: String(id) } : {} }),
})

const months = ref<string[]>([])
const issueDate = ref<string | null>(today)
const dueDate = ref<string | null>(dayjs().add(10, 'day').format('YYYY-MM-DD'))
const changeAmounts = ref(false)
const tuition = ref<string | null>(null)
const discount = ref<string | null>(null)

const preview = ref<NewInvoicePreview | null>(null)
const loading = ref(false)
const loadError = ref<string | null>(null)
const saving = ref(false)
let request = 0
async function load(): Promise<void> {
  if (!studentId.value) {
    preview.value = null
    return
  }
  const mine = ++request
  loading.value = true
  loadError.value = null
  try {
    const result = await previewInvoice(studentId.value, months.value, changeAmounts.value ? { tuition: tuition.value ? Number(tuition.value) : null, discount: discount.value ? Number(discount.value) : null } : {})
    if (mine === request) preview.value = result
  } catch (failure) {
    if (mine === request) loadError.value = toApiError(failure).message
  } finally {
    if (mine === request) loading.value = false
  }
}
let timer: ReturnType<typeof setTimeout> | undefined
watch([studentId, months, changeAmounts, tuition, discount], () => {
  clearTimeout(timer)
  timer = setTimeout(load, 250)
}, { immediate: true })
watch(studentId, () => {
  months.value = []
  changeAmounts.value = false
})
watch(changeAmounts, (on) => {
  if (on && preview.value) {
    tuition.value = String(Math.round(Number(preview.value.amounts.tuition)))
    discount.value = String(Math.round(Number(preview.value.amounts.discount)))
  }
})

const dateProblem = computed(() => (issueDate.value && dueDate.value && dueDate.value < issueDate.value ? 'The due date cannot be before the issue date.' : null))
const canCreate = computed(() => !!preview.value && !preview.value.blocked && months.value.length > 0 && !!issueDate.value && !!dueDate.value && !dateProblem.value)

async function create(): Promise<void> {
  if (!canCreate.value || !studentId.value) return
  saving.value = true
  try {
    const invoice = await createInvoice(studentId.value, {
      months: months.value, issue_date: issueDate.value!, due_date: dueDate.value!,
      ...(changeAmounts.value ? { tuition: tuition.value ? Number(tuition.value) : null, discount: discount.value ? Number(discount.value) : null } : {}),
    })
    toast.success(`Invoice #${invoice.id} is made for ${formatMoney(invoice.net)}.`)
    await router.push({ name: 'invoice', params: { id: invoice.id } })
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader title="New invoice" description="For one student. For a whole class or a family, use Invoices for many.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: 'New invoice' }]" /></template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
      <div class="grid content-start gap-4">
        <Card>
          <CardContent class="grid gap-4 pt-5">
            <div class="grid gap-1.5">
              <Label for="invoice-student">Student</Label>
              <Combobox id="invoice-student" v-model="studentId" :options="studentOptions" placeholder="Type a name or GR number" />
            </div>
            <template v-if="preview">
              <Alert v-if="preview.blocked" tone="warning">
                <div>{{ preview.blocked }} <RouterLink v-if="preview.last_invoice" :to="{ name: 'invoice', params: { id: preview.last_invoice.id } }" class="font-medium underline">Open it</RouterLink></div>
              </Alert>
              <MonthPicker v-model="months" :months="preview.months" label="Months" />
              <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5"><Label for="invoice-issue">Issue date</Label><DateInput id="invoice-issue" v-model="issueDate" /></div>
                <div class="grid gap-1.5">
                  <Label for="invoice-due">Due date</Label>
                  <DateInput id="invoice-due" v-model="dueDate" :min="issueDate ?? undefined" :aria-invalid="!!dateProblem || undefined" />
                  <p v-if="dateProblem" class="text-sm text-danger">{{ dateProblem }}</p>
                </div>
              </div>
              <label class="flex items-center gap-2 text-sm">
                <input v-model="changeAmounts" type="checkbox" class="size-4 accent-primary" />
                Change the tuition or discount for this invoice
              </label>
              <div v-if="changeAmounts" class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5"><Label for="invoice-tuition">Tuition for all months</Label><MoneyInput id="invoice-tuition" v-model="tuition" :decimals="0" /></div>
                <div class="grid gap-1.5"><Label for="invoice-discount">Discount for all months</Label><MoneyInput id="invoice-discount" v-model="discount" :decimals="0" /></div>
              </div>
            </template>
          </CardContent>
        </Card>
        <Card v-if="!studentId">
          <EmptyState :icon="FilePlus2" title="Choose a student" description="You will see the months that can be invoiced and what the invoice comes to." />
        </Card>
        <Card v-else-if="loadError">
          <EmptyState :icon="CircleAlert" title="The student's fees could not be loaded" :description="loadError">
            <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
          </EmptyState>
        </Card>
      </div>

      <Card v-if="studentId" class="content-start lg:sticky lg:top-20">
        <CardHeader title="The invoice comes to" :description="preview ? `${preview.student.name}${preview.student.class ? ` · ${preview.student.class.name}` : ''}` : undefined" />
        <CardContent>
          <Skeleton v-if="!preview" class="h-48 rounded-md" />
          <template v-else>
            <table class="w-full text-sm" :aria-busy="loading || undefined">
              <caption class="sr-only">Invoice amounts</caption>
              <tbody>
                <tr class="border-b"><th scope="row" class="py-1.5 text-left font-normal">Tuition ({{ months.length }} {{ months.length === 1 ? 'month' : 'months' }})</th><td class="py-1.5 text-right tabular-nums">{{ formatMoney(preview.amounts.tuition) }}</td></tr>
                <tr v-for="fee in preview.amounts.others" :key="fee.name" class="border-b"><th scope="row" class="py-1.5 text-left font-normal">{{ fee.name }}{{ fee.onetime ? ' (once)' : '' }}</th><td class="py-1.5 text-right tabular-nums">{{ formatMoney(fee.amount) }}</td></tr>
                <tr v-if="Number(preview.amounts.arrears)" class="border-b"><th scope="row" class="py-1.5 text-left font-normal">Arrears from invoice #{{ preview.last_invoice?.id }}</th><td class="py-1.5 text-right tabular-nums">{{ formatMoney(preview.amounts.arrears) }}</td></tr>
                <tr v-if="Number(preview.amounts.discount)" class="border-b"><th scope="row" class="py-1.5 text-left font-normal">Discount</th><td class="py-1.5 text-right tabular-nums">− {{ formatMoney(preview.amounts.discount) }}</td></tr>
                <tr><th scope="row" class="pt-2 text-left font-semibold">Payable{{ dueDate ? ` by ${formatDate(dueDate)}` : '' }}</th><td class="pt-2 text-right text-lg font-semibold tabular-nums">{{ formatMoney(preview.amounts.net) }}</td></tr>
              </tbody>
            </table>
            <p class="mt-1 text-xs text-muted-foreground">After the due date: {{ formatMoney(Number(preview.amounts.net) + Number(preview.amounts.late_fee)) }} (late fee {{ formatMoney(preview.amounts.late_fee) }}).</p>
            <p v-if="preview.amounts.others.some((fee) => fee.onetime)" class="mt-2 text-xs text-muted-foreground">One-time fees are charged on this invoice only and then switched off.</p>
            <Button class="mt-4 w-full" :disabled="!canCreate" :loading="saving" @click="create"><FilePlus2 v-if="!saving" aria-hidden="true" />Make invoice</Button>
            <p v-if="!months.length && !preview.blocked" class="mt-2 text-center text-xs text-muted-foreground">Pick at least one month.</p>
          </template>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
