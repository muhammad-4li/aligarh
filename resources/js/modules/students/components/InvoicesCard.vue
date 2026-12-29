<script setup lang="ts">
import { FileText, ReceiptText } from '@lucide/vue'
import { onMounted, ref } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Badge, Button, Card, CardHeader, Skeleton } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { classic } from '../api'
import type { StudentInvoice } from '../types'

/** A student's (or a family's) fee invoices. `newInvoiceHref` shows a "New invoice" button. */
const props = defineProps<{ load: () => Promise<StudentInvoice[]>; newInvoiceHref?: string; showStudent?: boolean }>()
const auth = useAuthStore()
const invoices = ref<StudentInvoice[]>([])
const loading = ref(true)
const error = ref<string | null>(null)

onMounted(async () => {
  try {
    invoices.value = await props.load()
  } catch (failure) {
    error.value = toApiError(failure).message
  } finally {
    loading.value = false
  }
})

function months(invoice: StudentInvoice): string {
  const list = invoice.months.length ? invoice.months : invoice.month ? [invoice.month] : []
  return list.map((month) => dayjs(`${month}-01`).format('MMM YYYY')).join(', ') || '–'
}

const tone = { paid: 'success', partly_paid: 'warning', unpaid: 'danger' } as const
const label = { paid: 'Paid', partly_paid: 'Partly paid', unpaid: 'Unpaid' } as const
</script>

<template>
  <Card>
    <CardHeader title="Fee invoices" description="Newest first">
      <template v-if="newInvoiceHref || $slots.actions" #actions>
        <slot name="actions" :invoices="invoices" />
        <Button v-if="newInvoiceHref" as="a" :href="newInvoiceHref" variant="outline" size="sm"><ReceiptText aria-hidden="true" />New invoice</Button>
      </template>
    </CardHeader>
    <div class="mt-4">
      <div v-if="loading" class="grid gap-2 px-5 pb-5"><Skeleton v-for="n in 3" :key="n" class="h-10" /></div>
      <p v-else-if="error" class="px-5 pb-5 text-sm text-danger">{{ error }}</p>
      <EmptyState v-else-if="invoices.length === 0" :icon="FileText" title="No invoices yet" />
      <div v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <caption class="sr-only">Fee invoices</caption>
          <thead class="bg-muted/60 text-xs text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="h-9 px-5 text-left font-semibold">Months</th>
              <th scope="col" class="hidden px-3 text-left font-semibold sm:table-cell">Due</th>
              <th scope="col" class="px-3 text-right font-semibold">Payable</th>
              <th scope="col" class="px-3 text-right font-semibold">Paid</th>
              <th scope="col" class="px-3 text-left font-semibold">Status</th>
              <th scope="col" class="px-5 text-right font-semibold"><span class="sr-only">Print</span></th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="invoice in invoices" :key="invoice.id">
              <td class="px-5 py-2.5">
                <span class="font-medium">{{ months(invoice) }}</span>
                <span class="block text-xs text-muted-foreground">
                  No. {{ invoice.id }}<template v-if="showStudent && invoice.student"> · {{ invoice.student.name }}</template>
                </span>
              </td>
              <td class="hidden px-3 py-2.5 sm:table-cell">{{ formatDate(invoice.due_date) || '–' }}</td>
              <td class="px-3 py-2.5 text-right tabular-nums">{{ formatMoney(invoice.net) }}</td>
              <td class="px-3 py-2.5 text-right tabular-nums">
                {{ formatMoney(invoice.paid) }}
                <span v-if="invoice.paid_on" class="block text-xs text-muted-foreground">{{ formatDate(invoice.paid_on) }}</span>
              </td>
              <td class="px-3 py-2.5"><Badge :tone="tone[invoice.status]">{{ label[invoice.status] }}</Badge></td>
              <td class="px-5 py-2.5 text-right whitespace-nowrap">
                <a v-if="auth.can('fee.chalan.print')" :href="classic.challan(invoice.id)" class="text-sm font-medium text-primary hover:underline">Fee Voucher</a>
                <a v-if="Number(invoice.paid) > 0 && auth.can('fee.invoice.print')" :href="classic.invoice(invoice.id)" class="ml-3 text-sm font-medium text-primary hover:underline">Receipt</a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </Card>
</template>
