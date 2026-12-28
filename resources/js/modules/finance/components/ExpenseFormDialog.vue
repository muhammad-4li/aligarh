<script setup lang="ts">
import { Save } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import { Button, ChoiceGroup, Dialog, Textarea } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { formatMoney } from '@/lib/money'
import { saveExpense } from '../api'
import { EXPENSE_TYPES, type Expense } from '../types'

/** Record an expense, or change one when `expense` is given. */
const props = defineProps<{ expense?: Expense | null }>()
const emit = defineEmits<{ saved: [expense: Expense] }>()
const open = defineModel<boolean>('open', { default: false })
const today = dayjs().format('YYYY-MM-DD')

const schema = z.object({
  type: z.enum(EXPENSE_TYPES, { error: 'Choose what kind of expense it is.' }),
  description: z.string({ error: 'Say what it was for.' }).trim().min(1, 'Say what it was for, e.g. Electricity bill for October.').max(2048),
  amount: z.string({ error: 'Enter the amount.' }).regex(/^\d+$/, 'Enter the amount in whole rupees.').transform(Number).refine((value) => value > 0, 'Enter the amount.'),
  date: z.string({ error: 'Enter the date.' }).min(1, 'Enter the date.'),
})

function valuesFrom(expense?: Expense | null) {
  const type = EXPENSE_TYPES.find((item) => item.toLowerCase() === expense?.type.toLowerCase())
  return { type, description: expense?.description ?? '', amount: expense ? String(Math.round(Number(expense.amount))) : null, date: expense?.date ?? today }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.expense) as never }, async (values) => {
  const saved = await saveExpense(props.expense?.id ?? null, values)
  toast.success(props.expense ? 'The expense is saved.' : `Expense of ${formatMoney(saved.amount)} is recorded.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.expense) as never }))

const typeOptions = EXPENSE_TYPES.map((value) => ({ value, label: value }))
const errors = form.errors
const [type] = form.defineField('type')
const [description, descriptionAttrs] = form.defineField('description')
const [amount, amountAttrs] = form.defineField('amount')
const [date, dateAttrs] = form.defineField('date')
</script>

<template>
  <Dialog v-model:open="open" description="Amounts are in whole rupees." :title="expense ? 'Edit the expense' : 'Record an expense'">
    <form id="expense-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Kind" required :error="errors.type" class="sm:col-span-2">
        <ChoiceGroup v-model="type" v-bind="f" :options="typeOptions" :invalid="!!errors.type" />
      </FormField>
      <FormField v-slot="f" label="Date" required :error="errors.date">
        <DateInput v-model="date" v-bind="{ ...f, ...dateAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Amount" required :error="errors.amount">
        <MoneyInput v-model="amount" v-bind="{ ...f, ...amountAttrs }" :decimals="0" />
      </FormField>
      <FormField v-slot="f" label="What it was for" required :error="errors.description" class="sm:col-span-2">
        <Textarea v-model="description" v-bind="{ ...f, ...descriptionAttrs }" rows="2" placeholder="e.g. Electricity bill for October" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="expense-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ expense ? 'Save changes' : 'Save expense' }}</Button>
    </template>
  </Dialog>
</template>
