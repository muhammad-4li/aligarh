<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Plus, RefreshCw, Save, Trash2, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Input, Label, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { getInvoice, updateInvoice } from '../api'
import MonthPicker from '../components/MonthPicker.vue'
import type { FeeInvoice } from '../types'

/** Change an invoice's dates, months, lines, discount and late fee. The total is the sum of the lines. */
const props = defineProps<{ id: number }>()
const router = useRouter()
const confirm = useConfirm()
useHead({ title: computed(() => `Edit invoice #${props.id}`) })

const invoice = ref<FeeInvoice | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const saving = ref(false)
const form = ref({ issue_date: null as string | null, due_date: null as string | null, months: [] as string[], lines: [] as Array<{ name: string; amount: string | null }>, discount: null as string | null, late_fee: null as string | null })
const snapshot = ref('')
let saved = false

const whole = (value: string | number | null) => Math.round(Number(value || 0))
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await getInvoice(props.id)
    invoice.value = result
    form.value = {
      issue_date: result.issued_on, due_date: result.due_date, months: [...result.months],
      lines: result.lines.map((line) => ({ name: line.name, amount: String(whole(line.amount)) })),
      discount: String(whole(result.discount)), late_fee: String(whole(result.late_fee)),
    }
    if (!form.value.lines.some((line) => line.name === 'Arrears') && Number(result.arrears)) form.value.lines.push({ name: 'Arrears', amount: String(whole(result.arrears)) })
    snapshot.value = JSON.stringify(form.value)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

const dirty = computed(() => !!invoice.value && JSON.stringify(form.value) !== snapshot.value)
onBeforeRouteLeave(async () => saved || !dirty.value || confirm({ title: 'Leave without saving?', description: 'Your changes to the invoice are not saved yet.', confirmLabel: 'Leave', danger: true }))

/** Months to offer: six before the first month on the invoice to twelve after the last. */
const monthChoices = computed(() => {
  const months = form.value.months.length ? [...form.value.months].sort() : [dayjs().format('YYYY-MM')]
  const list: Array<{ month: string }> = []
  for (let month = dayjs(`${months[0]}-01`).subtract(6, 'month'); !month.isAfter(dayjs(`${months.at(-1)}-01`).add(12, 'month')); month = month.add(1, 'month')) list.push({ month: month.format('YYYY-MM') })
  return list
})
const total = computed(() => form.value.lines.reduce((sum, line) => sum + whole(line.amount), 0))
const net = computed(() => total.value - whole(form.value.discount))
const problem = computed(() => {
  if (!form.value.issue_date || !form.value.due_date) return 'Enter the issue and due dates.'
  if (form.value.due_date < form.value.issue_date) return 'The due date cannot be before the issue date.'
  if (!form.value.months.length) return 'Pick at least one month.'
  if (!form.value.lines.length || form.value.lines.some((line) => !line.name.trim())) return 'Name every line.'
  const names = form.value.lines.map((line) => line.name.trim().toLowerCase())
  if (new Set(names).size !== names.length) return 'Two lines have the same name.'
  if (net.value < 0) return 'The discount cannot be more than the total.'
  return null
})

async function save(): Promise<void> {
  if (problem.value || !invoice.value) return
  saving.value = true
  try {
    await updateInvoice(invoice.value.id, {
      issue_date: form.value.issue_date!, due_date: form.value.due_date!, months: form.value.months,
      lines: form.value.lines.map((line) => ({ name: line.name.trim(), amount: whole(line.amount) })),
      discount: whole(form.value.discount), late_fee: whole(form.value.late_fee),
    })
    saved = true
    toast.success(`Invoice #${invoice.value.id} is saved.`)
    await router.push({ name: 'invoice', params: { id: invoice.value.id } })
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader :title="`Edit invoice #${id}`" :description="invoice?.student?.name">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: `#${id}`, to: { name: 'invoice', params: { id } } }, { label: 'Edit' }]" /></template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The invoice could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <div v-else-if="invoice" class="grid gap-4 lg:grid-cols-[1fr_20rem]">
      <div class="grid content-start gap-4">
        <Card>
          <CardContent class="grid gap-4 pt-5">
            <div class="grid max-w-md gap-4 sm:grid-cols-2">
              <div class="grid gap-1.5"><Label for="edit-issue">Issue date</Label><DateInput id="edit-issue" v-model="form.issue_date" /></div>
              <div class="grid gap-1.5"><Label for="edit-due">Due date</Label><DateInput id="edit-due" v-model="form.due_date" :min="form.issue_date ?? undefined" /></div>
            </div>
            <MonthPicker v-model="form.months" :months="monthChoices" label="Months" />
          </CardContent>
        </Card>
        <Card>
          <CardHeader title="Lines" description="Tuition, arrears and other fees on this invoice." />
          <CardContent class="grid gap-2">
            <div v-for="(line, index) in form.lines" :key="index" class="flex items-center gap-2">
              <Input v-model="line.name" :aria-label="`Name of line ${index + 1}`" class="flex-1" />
              <MoneyInput v-model="line.amount" :decimals="0" :aria-label="`Amount of ${line.name || `line ${index + 1}`}`" class="w-36" />
              <Button variant="ghost" size="icon-sm" :disabled="form.lines.length === 1" :aria-label="`Remove ${line.name || `line ${index + 1}`}`" @click="form.lines.splice(index, 1)"><Trash2 aria-hidden="true" /></Button>
            </div>
            <Button v-if="form.lines.length < 20" variant="outline" size="sm" class="justify-self-start" @click="form.lines.push({ name: '', amount: '0' })"><Plus aria-hidden="true" />Add a line</Button>
          </CardContent>
        </Card>
      </div>
      <Card class="content-start lg:sticky lg:top-20">
        <CardHeader title="Totals" />
        <CardContent class="grid gap-3 text-sm">
          <div class="flex justify-between"><span>Total</span><b class="tabular-nums">{{ formatMoney(total) }}</b></div>
          <div class="grid gap-1.5"><Label for="edit-discount">Discount</Label><MoneyInput id="edit-discount" v-model="form.discount" :decimals="0" /></div>
          <div class="flex justify-between border-t pt-2"><span class="font-semibold">Payable by the due date</span><b class="tabular-nums">{{ formatMoney(net) }}</b></div>
          <div class="grid gap-1.5"><Label for="edit-late">Late fee after the due date</Label><MoneyInput id="edit-late" v-model="form.late_fee" :decimals="0" /></div>
          <p v-if="Number(invoice.paid) > 0" class="text-xs text-muted-foreground">The payment of {{ formatMoney(invoice.paid) }} stays as recorded.</p>
          <p v-if="problem" class="text-sm font-medium text-danger" role="alert">{{ problem }}</p>
          <Button :disabled="!dirty || !!problem" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save invoice</Button>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
