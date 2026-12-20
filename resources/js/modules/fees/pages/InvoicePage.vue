<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Banknote, Pencil, Printer, ReceiptText, RefreshCw, RotateCcw, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { getInvoice, printLinks, removePayment } from '../api'
import InvoiceStatusBadge from '../components/InvoiceStatusBadge.vue'
import PaymentDialog from '../components/PaymentDialog.vue'
import type { FeeInvoice } from '../types'

/** One invoice: what it is for, what is payable before and after the due date, and its payment. */
const props = defineProps<{ id: number }>()
const auth = useAuthStore()
const confirm = useConfirm()
const invoice = ref<FeeInvoice | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const payOpen = ref(false)
useHead({ title: computed(() => `Invoice #${props.id}`) })

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    invoice.value = await getInvoice(props.id)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

const paid = computed(() => !!invoice.value && Number(invoice.value.paid) > 0)
const months = computed(() => invoice.value?.months.map((month) => dayjs(`${month}-01`).format('MMMM YYYY')).join(', ') || '–')
async function undo(): Promise<void> {
  if (!invoice.value) return
  const yes = await confirm({
    title: `Remove the payment on invoice #${invoice.value.id}?`,
    description: `The ${formatMoney(invoice.value.paid)} recorded on ${formatDate(invoice.value.paid_on)} is removed and the invoice shows as not paid.`,
    confirmLabel: 'Remove payment',
    danger: true,
  })
  if (!yes) return
  try {
    invoice.value = await removePayment(invoice.value.id)
    toast.success('The payment is removed.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
</script>

<template>
  <div>
    <PageHeader :title="`Invoice #${id}`" :description="invoice?.student ? `${invoice.student.name}${invoice.student.class ? ` · ${invoice.student.class.name}` : ''}` : undefined">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: `#${id}` }]" /></template>
      <template v-if="invoice" #actions>
        <Button v-if="auth.can('fee.chalan.print')" as-child variant="outline"><a :href="printLinks.challan(invoice.id)" target="_blank" rel="noopener"><Printer aria-hidden="true" />Challan</a></Button>
        <Button v-if="paid && auth.can('fee.invoice.print')" as-child variant="outline"><a :href="printLinks.receipt(invoice.id)" target="_blank" rel="noopener"><ReceiptText aria-hidden="true" />Receipt</a></Button>
        <Button v-if="auth.can('fee.edit.invoice.post')" as-child variant="outline"><RouterLink :to="{ name: 'invoice-edit', params: { id: invoice.id } }"><Pencil aria-hidden="true" />Edit</RouterLink></Button>
        <Button v-if="!paid && auth.can('fee.collect.store')" @click="payOpen = true"><Banknote aria-hidden="true" />Record payment</Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-4 lg:grid-cols-3" aria-busy="true"><Skeleton class="h-64 rounded-lg lg:col-span-2" /><Skeleton class="h-64 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The invoice could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <div v-else-if="invoice" class="grid gap-4 lg:grid-cols-3">
      <Card class="lg:col-span-2">
        <CardHeader title="Charges" :description="`For ${months}`" />
        <CardContent>
          <table class="w-full text-sm">
            <caption class="sr-only">Charges on invoice #{{ invoice.id }}</caption>
            <tbody>
              <tr v-for="line in invoice.lines" :key="line.name" class="border-b">
                <th scope="row" class="py-2 text-left font-normal">{{ line.name }}</th>
                <td class="py-2 text-right tabular-nums">{{ formatMoney(line.amount) }}</td>
              </tr>
              <tr class="border-b">
                <th scope="row" class="py-2 text-left font-medium">Total</th>
                <td class="py-2 text-right font-medium tabular-nums">{{ formatMoney(invoice.total) }}</td>
              </tr>
              <tr v-if="Number(invoice.discount)" class="border-b">
                <th scope="row" class="py-2 text-left font-normal">Discount</th>
                <td class="py-2 text-right tabular-nums">− {{ formatMoney(invoice.discount) }}</td>
              </tr>
              <tr class="border-b">
                <th scope="row" class="py-2 text-left font-semibold">Payable by {{ formatDate(invoice.due_date) }}</th>
                <td class="py-2 text-right font-semibold tabular-nums">{{ formatMoney(invoice.net) }}</td>
              </tr>
              <tr>
                <th scope="row" class="py-2 text-left font-normal text-muted-foreground">After the due date (late fee {{ formatMoney(invoice.late_fee) }})</th>
                <td class="py-2 text-right tabular-nums text-muted-foreground">{{ formatMoney(invoice.payable_after_due) }}</td>
              </tr>
            </tbody>
          </table>
        </CardContent>
      </Card>

      <Card class="content-start">
        <CardHeader title="Payment" />
        <CardContent class="grid gap-3 text-sm">
          <div class="flex items-center justify-between"><span class="text-muted-foreground">Status</span><InvoiceStatusBadge :status="invoice.status" /></div>
          <div class="flex items-center justify-between"><span class="text-muted-foreground">Issued</span><span>{{ formatDate(invoice.issued_on) }}</span></div>
          <template v-if="paid">
            <div class="flex items-center justify-between"><span class="text-muted-foreground">Paid</span><span class="font-medium tabular-nums">{{ formatMoney(invoice.paid) }}</span></div>
            <div class="flex items-center justify-between"><span class="text-muted-foreground">On</span><span>{{ formatDate(invoice.paid_on) }}{{ invoice.method ? ` · ${invoice.method === 'Chalan' ? 'Bank challan' : 'Cash'}` : '' }}</span></div>
            <Button v-if="invoice.can_remove_payment && auth.can('fee.edit.invoice.post')" variant="ghost" size="sm" class="justify-self-start text-danger" @click="undo"><RotateCcw aria-hidden="true" />Remove payment</Button>
          </template>
          <p v-else class="text-muted-foreground">Not paid yet.</p>
          <RouterLink v-if="invoice.student && auth.can('students.profile')" :to="{ name: 'student', params: { id: invoice.student.id } }" class="font-medium text-primary hover:underline">Open {{ invoice.student.name }}'s profile</RouterLink>
        </CardContent>
      </Card>
    </div>

    <PaymentDialog v-if="invoice" v-model:open="payOpen" :invoice="invoice" @paid="(result) => (invoice = result)" />
  </div>
</template>
