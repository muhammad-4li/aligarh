<script setup lang="ts">
import { useHead } from '@unhead/vue'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import ClassSheet from '@/components/grid/ClassSheet.vue'
import type { GridColumn } from '@/components/grid/types'

/** The monthly fees of a whole class on one sheet. Invoices already made keep their amounts. */
useHead({ title: 'Class fees' })
const amount = (key: string, label: string): GridColumn => ({
  key, label, align: 'right', width: 'w-28', inputmode: 'numeric', maxlength: 12,
  clean: (text) => text.replace(/^rs\.?/i, '').replace(/[,\s]/g, '').replace(/\.0+$/, ''),
  check: (text) => (text === '' ? 'An amount, or 0' : /^\d{1,8}$/.test(text) ? null : 'Whole rupees'),
})
const total = (text: (column: string) => string): number => (Number(text('tuition_fee')) || 0) + (Number(text('other_fees')) || 0)
const columns: GridColumn[] = [
  amount('tuition_fee', 'Monthly tuition'),
  { key: 'other_fees', label: 'Other fees', hint: 'changed on the student', align: 'right', width: 'w-28', readonly: true, show: (text) => Number(text).toLocaleString('en-US') },
  {
    ...amount('discount', 'Discount'),
    check: (text, other) => (text === '' ? 'An amount, or 0' : !/^\d{1,8}$/.test(text) ? 'Whole rupees' : Number(text) > total(other) ? 'More than the total' : null),
  },
  amount('late_fee', 'Late fee'),
]
const result = { label: 'To pay each month', value: (_id: number, text: (column: string) => string) => (total(text) - (Number(text('discount')) || 0)).toLocaleString('en-US') }
</script>

<template>
  <div class="min-w-0">
    <PageHeader title="Class fees" description="Every student's monthly fee on one sheet. New invoices use these amounts; invoices already made do not change.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Fees', to: { name: 'fees' } }, { label: 'Class fees' }]" /></template>
    </PageHeader>
    <ClassSheet sheet="fee-sheet" caption="Monthly fees" :columns="columns" :result="result" saved-text="The fees are saved." />
  </div>
</template>
