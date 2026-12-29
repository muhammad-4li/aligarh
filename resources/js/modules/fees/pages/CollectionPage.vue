<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { CheckCheck, Printer, ScanBarcode } from '@lucide/vue'
import { computed, onMounted, ref, shallowRef } from 'vue'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import EntryGrid from '@/components/grid/EntryGrid.vue'
import type { GridColumn, GridRow } from '@/components/grid/types'
import { draftRows, parseCopied, useEntryGrid } from '@/components/grid/useEntryGrid'
import { Button, Card, CardContent, CardHeader, ChoiceGroup, Input, Label, Select } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { cn } from '@/lib/cn'
import { dayjs, formatDate, parseTypedDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { ALL, idOptions } from '@/lib/filters'
import { useClassOptions } from '@/lib/lookups/classes'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { getInvoicesToCollect, printLinks, recordPayments } from '../api'
import type { InvoiceToCollect, PaymentInput } from '../types'

/**
 * Take many payments in one go: a class's unpaid invoices, or fee vouchers scanned (or typed) one after
 * another. The day and cash or bank are set once for the sheet and can be changed for a single row.
 */
useHead({ title: 'Collect fees' })
const auth = useAuthStore()
const confirm = useConfirm()
const { classes } = useClassOptions()
const today = dayjs().format('YYYY-MM-DD')
const DRAFT = 'fees'

const paidOn = ref<string | null>(today)
const method = ref<PaymentInput['method']>('Cash')
const methodOptions = [{ value: 'Cash' as const, label: 'Cash' }, { value: 'Chalan' as const, label: 'Bank' }]
const methodName = (value: string): string => (value === 'Chalan' ? 'Bank' : 'Cash')

const invoices = shallowRef(new Map<number, InvoiceToCollect>())
const dayOf = (other: (column: string) => string): string => other('paid_on') || (paidOn.value ?? today)
function payable(id: number, day: string): number {
  const invoice = invoices.value.get(id)
  if (!invoice) return 0
  return Math.round(Number(invoice.net) + (invoice.due_date && day > invoice.due_date ? Number(invoice.late_fee) : 0))
}
const columns = computed<GridColumn[]>(() => [
  { key: 'due', label: 'Due', width: 'w-24', readonly: true, compute: (id) => formatDate(invoices.value.get(id)?.due_date) },
  { key: 'payable', label: 'Payable', hint: 'with late fee', align: 'right', readonly: true, compute: (id, other) => payable(id, dayOf(other)).toLocaleString('en-US') },
  {
    key: 'amount', label: 'Amount paid', hint: 'F for full', align: 'right', width: 'w-28', inputmode: 'numeric', maxlength: 12,
    clean: (text, id, other) => {
      const amount = text.replace(/^rs\.?/i, '').replace(/[,\s]/g, '').replace(/\.0+$/, '')
      return /^(f|full)$/i.test(amount) ? String(payable(id, dayOf(other))) : amount
    },
    check: (text, other, id) => {
      if (text === '') return null
      if (!/^\d{1,9}$/.test(text) || Number(text) < 1) return 'Whole rupees'
      const most = payable(id, dayOf(other))
      return Number(text) > most ? `Up to ${most.toLocaleString('en-US')}` : null
    },
  },
  {
    key: 'paid_on', label: 'Paid on', width: 'w-32', placeholder: formatDate(paidOn.value),
    clean: (text) => parseTypedDate(text) ?? text.trim(),
    show: (text) => formatDate(text) || text,
    check: (text) => (text === '' ? null : !/^\d{4}-\d\d-\d\d$/.test(text) ? 'Not a date' : text > today ? 'In the future' : null),
  },
  { key: 'method', label: 'Paid by', placeholder: methodName(method.value), options: methodOptions, clean: (text) => (/^(bank|chalan|challan)$/i.test(text.trim()) ? 'Chalan' : /^cash$/i.test(text.trim()) ? 'Cash' : text.trim()), check: (text) => (['', 'Cash', 'Chalan'].includes(text) ? null : 'Cash or Bank') },
])

const payments = computed(() => grid.rows.value.filter((row) => grid.value(row.id, 'amount') !== '').map((row) => ({
  id: row.id,
  amount: Number(grid.value(row.id, 'amount')),
  paid_on: dayOf(grid.others(row.id)),
  method: (grid.value(row.id, 'method') || method.value) as PaymentInput['method'],
})))
const sum = (list: Array<{ amount: number }>): number => list.reduce((total, payment) => total + (payment.amount || 0), 0)
const totals = computed(() => {
  const parts = methodOptions.map(({ value, label }) => ({ label, amount: sum(payments.value.filter((payment) => payment.method === value)) })).filter((part) => part.amount)
  return `${payments.value.length} ${payments.value.length === 1 ? 'payment' : 'payments'}, ${formatMoney(sum(payments.value))}${parts.length > 1 ? ` (${parts.map((part) => `${part.label.toLowerCase()} ${formatMoney(part.amount)}`).join(', ')})` : parts.length ? ` in ${parts[0]!.label === 'Bank' ? 'the bank' : 'cash'}` : ''}`
})

/** What was just recorded, with receipts to print. */
const recorded = ref<Array<{ id: number; name: string; amount: number }>>([])
const grid = useEntryGrid({
  columns,
  before: async () => {
    if (!paidOn.value) {
      toast.error('Enter the day of the payments.')
      return false
    }
    if (!payments.value.length) {
      toast.error('Enter the amount of at least one payment.')
      return false
    }
    return confirm({ title: `Record ${totals.value}?`, description: 'Rows without an amount stay unpaid.', confirmLabel: 'Record payments' })
  },
  save: async () => {
    const sent = payments.value
    const names = new Map(grid.rows.value.map((row) => [row.id, row.name]))
    const result = await recordPayments(sent)
    toast.success(`${result.count} ${result.count === 1 ? 'payment is' : 'payments are'} recorded, ${formatMoney(result.total)} in all.`)
    recorded.value = [...sent.map(({ id, amount }) => ({ id, amount, name: names.get(id) ?? '' })), ...recorded.value]
    const paid = new Set(sent.map((payment) => payment.id))
    return grid.rows.value.filter((row) => !paid.has(row.id))
  },
  reload: async () => grid.rows.value,
})

function toRow(invoice: InvoiceToCollect): GridRow {
  invoices.value.set(invoice.id, invoice)
  const months = invoice.months.map((month) => dayjs(`${month}-01`).format('MMM YY'))
  return {
    id: invoice.id,
    name: invoice.student?.name ?? 'Removed student',
    detail: [`#${invoice.id}`, invoice.student?.class?.name, months.length > 2 ? `${months[0]} to ${months.at(-1)}` : months.join(', ')].filter(Boolean).join(' · '),
    cells: { amount: '', paid_on: '', method: '' },
  }
}
function add(list: InvoiceToCollect[], keep = grid.rows.value): void {
  const fresh = new Set(list.map((invoice) => invoice.id))
  grid.refresh([...list.map(toRow), ...keep.filter((row) => !fresh.has(row.id))])
}

// Entries not saved from before: fetch their invoices again. Ones paid meanwhile are left out.
const ready = ref(false)
onMounted(async () => {
  const ids = draftRows(DRAFT)
  try {
    grid.start(DRAFT, ids.length ? (await getInvoicesToCollect({ ids })).invoices.map(toRow) : [])
  } catch {
    // The entries stay in the browser for the next visit.
  } finally {
    ready.value = true
  }
})

const classId = ref<string>()
const sectionId = ref(ALL)
const loadingClass = ref(false)
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const sectionOptions = computed(() => idOptions('All sections', classes.value.find((item) => String(item.id) === classId.value)?.sections ?? []))
/** A class takes the place of the class before it; rows with an entry stay. */
async function loadClass(): Promise<void> {
  if (!classId.value) return
  loadingClass.value = true
  try {
    const { invoices: found } = await getInvoicesToCollect({ class_id: classId.value, section_id: sectionId.value === ALL ? undefined : sectionId.value })
    const entered = grid.rows.value.filter((row) => columns.value.some((column) => grid.isChanged(row.id, column.key)))
    const kept = new Set(entered.map((row) => row.id))
    add([...found.filter((invoice) => !kept.has(invoice.id))], entered)
    if (!found.length) toast.info('Everyone here has paid: there is no unpaid invoice.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    loadingClass.value = false
  }
}

const scan = ref('')
const said = ref<{ text: string; wrong: boolean } | null>(null)
const amountColumn = computed(() => columns.value.find((column) => column.key === 'amount')!)
async function addNumbers(asked: Array<{ id: number; amount: string }>): Promise<void> {
  try {
    const { invoices: found, refused } = await getInvoicesToCollect({ ids: asked.map((item) => item.id) })
    const known = new Set(grid.rows.value.map((row) => row.id))
    add(found.filter((invoice) => !known.has(invoice.id)))
    for (const invoice of found) {
      const amount = asked.find((item) => item.id === invoice.id)?.amount
      // One already on the sheet keeps the amount typed for it.
      if (amount || !grid.value(invoice.id, 'amount')) grid.set(invoice.id, amountColumn.value, amount || 'F')
    }
    const added = found.length === 1 ? `#${found[0]!.id} ${found[0]!.student?.name ?? ''}: ${formatMoney(grid.value(found[0]!.id, 'amount'))}` : found.length ? `${found.length} invoices added` : ''
    said.value = { text: [added, ...refused.map((item) => item.reason)].filter(Boolean).join('. '), wrong: refused.length > 0 }
  } catch (failure) {
    said.value = { text: toApiError(failure).message, wrong: true }
  }
}
function onScan(): void {
  const number = scan.value.trim().replace(/^#/, '')
  scan.value = ''
  if (!number) return
  if (/^\d{1,10}$/.test(number)) void addNumbers([{ id: Number(number), amount: '' }])
  else said.value = { text: `"${number}" is not an invoice number.`, wrong: true }
}
/** A list copied from Excel: invoice numbers, with the amounts next to them or not. */
function onScanPaste(event: ClipboardEvent): void {
  const text = event.clipboardData?.getData('text/plain') ?? ''
  if (!/[\t\n]/.test(text.trim())) return
  event.preventDefault()
  const list = parseCopied(text).map((line) => ({ id: line[0]!.trim().replace(/^#/, ''), amount: line[1]?.trim() ?? '' })).filter((item) => /^\d{1,10}$/.test(item.id))
  if (list.length) void addNumbers(list.slice(0, 500).map((item) => ({ ...item, id: Number(item.id) })))
  else said.value = { text: 'There are no invoice numbers in what you pasted. They must be in the first column.', wrong: true }
}

function fillAll(): void {
  for (const row of grid.rows.value) if (!grid.value(row.id, 'amount')) grid.set(row.id, amountColumn.value, 'F')
}
</script>

<template>
  <div class="min-w-0">
    <PageHeader title="Collect fees" description="Scan fee vouchers one after another, or open a class and type what each student paid.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: 'Collect fees' }]" /></template>
    </PageHeader>

    <Card class="mb-4">
      <CardContent class="grid gap-4 pt-5 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_auto]">
        <div class="grid content-start gap-1.5">
          <Label for="collect-scan">Scan or type an invoice number</Label>
          <form class="relative" @submit.prevent="onScan">
            <ScanBarcode class="pointer-events-none absolute top-3 left-3 size-4 text-muted-foreground" aria-hidden="true" />
            <Input id="collect-scan" v-model="scan" class="pl-9" inputmode="numeric" autocomplete="off" autofocus placeholder="Number, then Enter" @paste="onScanPaste" />
          </form>
          <p v-if="said" role="status" :class="cn('text-xs', said.wrong ? 'font-medium text-danger' : 'text-success')">{{ said.text }}</p>
          <p v-else class="text-xs text-muted-foreground">You can also paste a list of numbers and amounts from Excel.</p>
        </div>
        <div class="grid content-start gap-1.5">
          <Label for="collect-class">Or a class's unpaid invoices</Label>
          <div class="flex gap-2">
            <Select id="collect-class" v-model="classId" :options="classOptions" :disabled="loadingClass" placeholder="Class" @update:model-value="() => { sectionId = ALL; void loadClass() }" />
            <Select v-if="sectionOptions.length > 2" v-model="sectionId" :options="sectionOptions" :disabled="loadingClass" aria-label="Section" @update:model-value="() => void loadClass()" />
          </div>
        </div>
        <div class="grid content-start gap-1.5">
          <Label for="collect-day">Paid on</Label>
          <DateInput id="collect-day" v-model="paidOn" :max="today" />
        </div>
        <div class="grid content-start gap-1.5">
          <Label for="collect-method">Paid by</Label>
          <ChoiceGroup id="collect-method" v-model="method" :options="methodOptions" aria-label="Paid by" />
        </div>
      </CardContent>
    </Card>

    <EntryGrid
      v-if="grid.rows.value.length"
      :grid="grid"
      caption="Payments"
      row-label="Student"
      save-label="Record payments"
      :summary="payments.length ? totals : 'No amounts entered yet'"
    >
      <template #actions>
        <Button variant="outline" @click="fillAll"><CheckCheck aria-hidden="true" />All paid in full</Button>
      </template>
    </EntryGrid>
    <Card v-else-if="ready && !recorded.length">
      <EmptyState :icon="ScanBarcode" title="No invoices on the sheet yet" description="Scan the barcode on a fee voucher, type its invoice number, or choose a class." />
    </Card>

    <Card v-if="recorded.length" :class="grid.rows.value.length ? 'mt-12' : 'mt-6'">
      <CardHeader :title="`Recorded now: ${formatMoney(sum(recorded))}`" :description="`${recorded.length} ${recorded.length === 1 ? 'payment' : 'payments'}`" />
      <CardContent>
        <ul class="grid gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="item in recorded" :key="item.id" class="flex items-center justify-between gap-2">
            <span class="truncate"><span class="tabular-nums text-muted-foreground">#{{ item.id }}</span> {{ item.name }}</span>
            <span class="flex items-center gap-2 tabular-nums">
              {{ formatMoney(item.amount) }}
              <a v-if="auth.can('fee.invoice.print')" :href="printLinks.receipt(item.id)" target="_blank" rel="noopener" :aria-label="`Print the receipt of ${item.name}`" class="text-primary"><Printer class="size-4" aria-hidden="true" /></a>
            </span>
          </li>
        </ul>
      </CardContent>
    </Card>
  </div>
</template>
