<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import { Button, ChoiceGroup, Dialog } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { formatMoney } from '@/lib/money'
import { useServerForm } from '@/lib/form'
import { payInvoice } from '../api'
import type { FeeInvoice } from '../types'

/** Record a payment. The amount starts at what is payable on the chosen day (late fee added after the due date). */
const props = defineProps<{ invoice: FeeInvoice }>()
const emit = defineEmits<{ paid: [invoice: FeeInvoice] }>()
const open = defineModel<boolean>('open', { default: false })
const today = dayjs().format('YYYY-MM-DD')

const payable = (date: string | null | undefined) =>
  Math.round(Number(props.invoice.net) + (date && props.invoice.due_date && date > props.invoice.due_date ? Number(props.invoice.late_fee) : 0))

const schema = z.object({
  paid_on: z.string({ error: 'Enter the day it was paid.' }).min(1, 'Enter the day it was paid.').refine((date) => date <= today, 'The payment date cannot be in the future.'),
  amount: z.string({ error: 'Enter the amount paid.' }).regex(/^\d+$/, 'Enter the amount paid in whole rupees.').transform(Number).refine((value) => value > 0, 'Enter the amount paid.'),
  method: z.enum(['Cash', 'Chalan'], { error: 'Choose how it was paid.' }),
})
const { form, submit, submitting } = useServerForm(schema, { initialValues: { paid_on: today, amount: String(payable(today)), method: 'Cash' } as never }, async (values) => {
  if (values.amount > payable(values.paid_on)) {
    form.setFieldError('amount', `The amount payable on that day is ${formatMoney(payable(values.paid_on))}.`)
    return
  }
  const result = await payInvoice(props.invoice.id, values)
  toast.success(`Payment of ${formatMoney(values.amount)} is recorded on invoice #${result.id}.`)
  open.value = false
  emit('paid', result)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: { paid_on: today, amount: String(payable(today)), method: 'Cash' } as never }))

const errors = form.errors
const [paidOn, paidOnAttrs] = form.defineField('paid_on')
const [amount, amountAttrs] = form.defineField('amount')
const [method] = form.defineField('method')
watch(paidOn, (date) => {
  if (date) amount.value = String(payable(date)) as never
})
const late = computed(() => !!paidOn.value && !!props.invoice.due_date && paidOn.value > props.invoice.due_date)
const methodOptions = [{ value: 'Cash' as const, label: 'Cash' }, { value: 'Chalan' as const, label: 'Bank challan' }]
</script>

<template>
  <Dialog v-model:open="open" :title="`Record payment for invoice #${invoice.id}`" :description="invoice.student?.name">
    <form id="payment-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Paid on" required :error="errors.paid_on">
        <DateInput v-model="paidOn" v-bind="{ ...f, ...paidOnAttrs }" :max="today" />
      </FormField>
      <FormField v-slot="f" label="Paid by" required :error="errors.method">
        <ChoiceGroup v-model="method" v-bind="f" :options="methodOptions" />
      </FormField>
      <FormField
        v-slot="f"
        label="Amount"
        required
        :error="errors.amount"
        class="sm:col-span-2"
        :hint="late ? `Paid after the due date, so the late fee of ${formatMoney(invoice.late_fee)} is added. A smaller amount carries the rest to the next invoice.` : 'A smaller amount carries the rest to the next invoice.'"
      >
        <MoneyInput v-model="amount" v-bind="{ ...f, ...amountAttrs }" :decimals="0" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="payment-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />Record payment</Button>
    </template>
  </Dialog>
</template>
