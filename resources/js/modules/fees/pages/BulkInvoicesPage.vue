<script setup lang="ts">
import { formatPhone } from '@/lib/contact'
import { useHead } from '@unhead/vue'
import { FilePlus2, Printer } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Combobox, Label, Select, Tabs } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useGuardianOptions } from '@/lib/lookups/guardians'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { createBulkInvoices, printLinks } from '../api'
import MonthPicker from '../components/MonthPicker.vue'
import type { BulkInvoiceResult } from '../types'

/**
 * Make invoices for every studying student of a class, or every studying child of a guardian, with the
 * same rules as one invoice. Students who already have one of the months, or whose last invoice is not
 * past its due date, are skipped and listed.
 */
useHead({ title: 'Invoices for many' })
const auth = useAuthStore()
const confirm = useConfirm()
const { classes } = useClassOptions()
const { guardians } = useGuardianOptions()
const today = dayjs().format('YYYY-MM-DD')

const tabs = computed(() => [
  ...(auth.can('fee.bulk.create.invoice') ? [{ value: 'class', label: 'A class' }] : []),
  ...(auth.can('fee.bulk.create.group.invoice') ? [{ value: 'family', label: 'A family' }] : []),
])
const mode = ref(tabs.value[0]?.value ?? 'class')
const classId = ref<string>()
const guardianId = ref<number>()
const months = ref<string[]>([])
const issueDate = ref<string | null>(today)
const dueDate = ref<string | null>(dayjs().add(10, 'day').format('YYYY-MM-DD'))
const saving = ref(false)
const result = ref<BulkInvoiceResult | null>(null)

/** The months of the session being worked in, as the classic form offered. */
const sessionMonths = computed(() => {
  const session = auth.academicSession
  const start = dayjs(session?.start ?? dayjs().startOf('year')).startOf('month')
  const end = dayjs(session?.end ?? dayjs().endOf('year')).startOf('month')
  const list: Array<{ month: string }> = []
  for (let month = start; !month.isAfter(end); month = month.add(1, 'month')) list.push({ month: month.format('YYYY-MM') })
  return list
})
onMounted(() => {
  const now = dayjs().format('YYYY-MM')
  if (sessionMonths.value.some((item) => item.month === now)) months.value = [now]
})

const target = computed(() => (mode.value === 'class' ? classes.value.find((item) => String(item.id) === classId.value)?.name : guardians.value.find((item) => item.id === guardianId.value)?.name))
const problem = computed(() => {
  if (!target.value) return mode.value === 'class' ? 'Choose a class.' : 'Choose a guardian.'
  if (!months.value.length) return 'Pick at least one month.'
  if (!issueDate.value || !dueDate.value) return 'Enter the issue and due dates.'
  if (dueDate.value < issueDate.value) return 'The due date cannot be before the issue date.'
  return null
})

async function make(): Promise<void> {
  if (problem.value) return
  const list = months.value.map((month) => dayjs(`${month}-01`).format('MMM YYYY')).join(', ')
  const yes = await confirm({
    title: mode.value === 'class' ? `Make invoices for ${target.value}?` : `Make invoices for ${target.value}'s children?`,
    description: `For ${list}, due ${formatDate(dueDate.value)}. Students who cannot get one now are skipped and listed.`,
    confirmLabel: 'Make invoices',
  })
  if (!yes) return
  saving.value = true
  try {
    result.value = await createBulkInvoices({
      ...(mode.value === 'class' ? { class_id: Number(classId.value) } : { guardian_id: guardianId.value }),
      months: months.value, issue_date: issueDate.value!, due_date: dueDate.value!,
    })
    toast.success(`${result.value.made.length} ${result.value.made.length === 1 ? 'invoice is' : 'invoices are'} made.`)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const guardianOptions = computed(() => guardians.value.map((item) => ({ value: item.id, label: item.phone ? `${item.name} (${formatPhone(item.phone)})` : item.name })))
</script>

<template>
  <div>
    <PageHeader title="Invoices for many" description="A whole class, or every child of one family, in one go.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: 'Invoices for many' }]" /></template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
      <Card>
        <CardContent class="grid gap-5 pt-5">
          <Tabs v-model="mode" :tabs="tabs">
            <template #class>
              <div class="grid max-w-xs gap-1.5"><Label for="bulk-class">Class</Label><Select id="bulk-class" v-model="classId" :options="classOptions" placeholder="Choose a class" /></div>
            </template>
            <template #family>
              <div class="grid max-w-sm gap-1.5"><Label for="bulk-guardian">Guardian</Label><Combobox id="bulk-guardian" v-model="guardianId" :options="guardianOptions" placeholder="Type a name" /></div>
            </template>
          </Tabs>
          <MonthPicker v-model="months" :months="sessionMonths" label="Months" />
          <div class="grid max-w-md gap-4 sm:grid-cols-2">
            <div class="grid gap-1.5"><Label for="bulk-issue">Issue date</Label><DateInput id="bulk-issue" v-model="issueDate" /></div>
            <div class="grid gap-1.5"><Label for="bulk-due">Due date</Label><DateInput id="bulk-due" v-model="dueDate" :min="issueDate ?? undefined" /></div>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <Button :disabled="!!problem" :loading="saving" @click="make"><FilePlus2 v-if="!saving" aria-hidden="true" />Make invoices</Button>
            <p v-if="problem" class="text-sm text-muted-foreground">{{ problem }}</p>
          </div>
        </CardContent>
      </Card>

      <Card v-if="result" class="content-start">
        <CardHeader :title="`${result.made.length} made, ${result.skipped.length} skipped`" />
        <CardContent class="grid gap-4 text-sm">
          <ul v-if="result.made.length" class="grid gap-1.5">
            <li v-for="item in result.made" :key="item.id" class="flex items-center justify-between gap-2">
              <RouterLink :to="{ name: 'invoice', params: { id: item.id } }" class="truncate font-medium hover:underline">#{{ item.id }} {{ item.student.name }}</RouterLink>
              <span class="flex items-center gap-2 tabular-nums">
                {{ formatMoney(item.net) }}
                <a v-if="auth.can('fee.chalan.print')" :href="printLinks.challan(item.id)" target="_blank" rel="noopener" :aria-label="`Print the fee voucher of ${item.student.name}`" class="text-primary"><Printer class="size-4" aria-hidden="true" /></a>
              </span>
            </li>
          </ul>
          <div v-if="result.skipped.length">
            <p class="mb-1.5 font-medium">Skipped</p>
            <ul class="grid gap-1.5 text-muted-foreground">
              <li v-for="item in result.skipped" :key="item.student.id"><span class="text-foreground">{{ item.student.name }}:</span> {{ item.reason }}</li>
            </ul>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
