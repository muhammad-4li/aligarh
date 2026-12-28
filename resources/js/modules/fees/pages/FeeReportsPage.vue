<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ChartColumn, ExternalLink } from '@lucide/vue'
import { computed, reactive, ref, watch } from 'vue'
import DateRangeInput from '@/components/app/DateRangeInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import MonthInput from '@/components/app/MonthInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, Combobox, Label, Select } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useClassOptions } from '@/lib/lookups/classes'
import { listPeople } from '@/modules/attendance/api'
import type { PersonOption } from '@/modules/attendance/types'
import { useAuthStore } from '@/stores/auth'
import { printLinks } from '../api'

/** Fee collection reports. Each opens in a new tab, ready to print, with the school's print layouts. */
useHead({ title: 'Fee reports' })
const auth = useAuthStore()
const { classes } = useClassOptions()
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))

const session = computed(() => auth.academicSession)
const thisMonth = dayjs().format('YYYY-MM')
const sessionStart = computed(() => (session.value ? dayjs(session.value.start).format('YYYY-MM') : thisMonth))
const sessionEnd = computed(() => (session.value ? dayjs(session.value.end).format('YYYY-MM') : thisMonth))
const clampMonth = (month: string) => (month < sessionStart.value ? sessionStart.value : month > sessionEnd.value ? sessionEnd.value : month)

const choice = reactive({
  receiptsStart: sessionStart.value, receiptsEnd: thisMonth, receiptsStudent: undefined as number | undefined,
  dailyStart: dayjs().format('YYYY-MM-DD') as string | null, dailyEnd: dayjs().format('YYYY-MM-DD') as string | null,
  unpaidClass: undefined as number | undefined, unpaidMonth: clampMonth(thisMonth),
  yearlyClass: undefined as number | undefined,
})
watch(session, () => {
  choice.receiptsStart = sessionStart.value
  choice.unpaidMonth = clampMonth(choice.unpaidMonth)
})

const students = ref<PersonOption[]>([])
watch(() => auth.can('fee-collection-reports.fee.receipts.statment'), async (yes) => {
  if (yes && !students.value.length) students.value = await listPeople('student').catch(() => [])
}, { immediate: true })
const studentOptions = computed(() => students.value.map((item) => ({ value: item.id, label: item.detail ? `${item.name} (${item.detail})` : item.name })))

interface Report {
  key: 'receipts' | 'daily' | 'freeship' | 'unpaid' | 'yearly'
  title: string
  description: string
  permission: string
  missing: () => string | null
  url: () => string
}
const reports: Report[] = [
  {
    key: 'receipts', title: 'Fee receipts', description: 'Invoices due between two months, with what was paid. Choose a student to see only theirs.',
    permission: 'fee-collection-reports.fee.receipts.statment',
    missing: () => (!choice.receiptsStart || !choice.receiptsEnd ? 'Choose both months.' : choice.receiptsEnd < choice.receiptsStart ? 'The last month is before the first.' : null),
    url: () => printLinks.report('receipts', { start: choice.receiptsStart, end: choice.receiptsEnd, student_id: choice.receiptsStudent }),
  },
  {
    key: 'daily', title: 'Daily collection', description: 'Money received each day between two dates, by fee and by cash or bank challan.',
    permission: 'fee-collection-reports.daily.fee.collection',
    missing: () => (!choice.dailyStart || !choice.dailyEnd ? 'Choose both days.' : choice.dailyEnd < choice.dailyStart ? 'The last day is before the first.' : null),
    url: () => printLinks.report('daily', { start: choice.dailyStart ?? undefined, end: choice.dailyEnd ?? undefined }),
  },
  {
    key: 'unpaid', title: 'Unpaid fees', description: "A class's studying students with each month from the start of the session that has no invoice yet, and what it comes to.",
    permission: 'fee-collection-reports.unpaid.fee.statment',
    missing: () => (!choice.unpaidClass ? 'Choose a class.' : !choice.unpaidMonth ? 'Choose a month.' : choice.unpaidMonth !== clampMonth(choice.unpaidMonth) ? 'Choose a month inside the session.' : null),
    url: () => printLinks.report('unpaid', { class: choice.unpaidClass, month: choice.unpaidMonth }),
  },
  {
    key: 'yearly', title: 'Yearly collection', description: "What each student of a class paid in each month of the session, with annual charges.",
    permission: 'fee-collection-reports.yearly.collection.statment',
    missing: () => (!choice.yearlyClass ? 'Choose a class.' : null),
    url: () => printLinks.report('yearly', { class: choice.yearlyClass }),
  },
  {
    key: 'freeship', title: 'Students with a discount', description: 'Every studying student who has a fee discount, by class and section.',
    permission: 'fee-collection-reports.free.ship.students', missing: () => null, url: () => printLinks.report('freeship'),
  },
]
const allowed = computed(() => reports.filter((report) => auth.can(report.permission)))
function open(report: Report): void {
  window.open(report.url(), '_blank', 'noopener')
}
</script>

<template>
  <div>
    <PageHeader title="Fee reports" description="Each report opens in a new tab, ready to print." />

    <div class="grid gap-3">
      <Card v-for="report in allowed" :key="report.key">
        <CardContent class="grid gap-3 py-4">
          <div>
            <p class="font-medium">{{ report.title }}</p>
            <p class="text-sm text-muted-foreground">{{ report.description }}</p>
          </div>
          <div class="flex flex-wrap items-end gap-3">
            <template v-if="report.key === 'receipts'">
              <div class="grid gap-1.5"><Label for="receipts-start">From month</Label><MonthInput id="receipts-start" v-model="choice.receiptsStart" class="w-44" /></div>
              <div class="grid gap-1.5"><Label for="receipts-end">To month</Label><MonthInput id="receipts-end" v-model="choice.receiptsEnd" :min="choice.receiptsStart || undefined" class="w-44" /></div>
              <div class="grid min-w-56 flex-1 gap-1.5"><Label for="receipts-student">Student (optional)</Label><Combobox id="receipts-student" v-model="choice.receiptsStudent" :options="studentOptions" placeholder="Everyone" /></div>
            </template>
            <template v-else-if="report.key === 'daily'">
              <div class="grid gap-1.5">
                <Label for="daily-period">Period</Label>
                <DateRangeInput
                  id="daily-period" :model-value="{ from: choice.dailyStart, to: choice.dailyEnd }" label="Period" :clearable="false" class="w-60"
                  @update:model-value="(range) => { choice.dailyStart = range.from ?? null; choice.dailyEnd = range.to ?? null }"
                />
              </div>
            </template>
            <template v-else-if="report.key === 'unpaid'">
              <div class="grid gap-1.5"><Label for="unpaid-class">Class</Label><Select id="unpaid-class" v-model="choice.unpaidClass" :options="classOptions" placeholder="Choose a class" class="w-44" /></div>
              <div class="grid gap-1.5"><Label for="unpaid-month">Up to month</Label><MonthInput id="unpaid-month" v-model="choice.unpaidMonth" :min="sessionStart" :max="sessionEnd" class="w-44" /></div>
            </template>
            <template v-else-if="report.key === 'yearly'">
              <div class="grid gap-1.5"><Label for="yearly-class">Class</Label><Select id="yearly-class" v-model="choice.yearlyClass" :options="classOptions" placeholder="Choose a class" class="w-44" /></div>
            </template>
            <div class="ml-auto flex flex-col items-end gap-1">
              <Button :disabled="!!report.missing()" :aria-label="`Open ${report.title}`" @click="open(report)"><ExternalLink aria-hidden="true" />Open</Button>
              <p v-if="report.missing()" class="text-xs text-muted-foreground">{{ report.missing() }}</p>
            </div>
          </div>
        </CardContent>
      </Card>
      <Card v-if="!allowed.length"><EmptyState :icon="ChartColumn" title="No reports for you" description="Ask an administrator if you need fee reports." /></Card>
    </div>
  </div>
</template>
