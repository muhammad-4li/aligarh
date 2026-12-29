<script setup lang="ts">
import { useHead } from '@unhead/vue'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import ClassSheet from '@/components/grid/ClassSheet.vue'
import type { GridColumn } from '@/components/grid/types'
import { cleanPhone, formatPhone, phoneProblem } from '@/lib/contact'
import { dayjs, formatDate, parseTypedDate } from '@/lib/dates'

/** The details most often missing or wrong, for a whole class on one sheet. */
useHead({ title: 'Class details' })
const today = dayjs().format('YYYY-MM-DD')
const columns = ([
  { key: 'father_name', label: 'Father name', width: 'w-44', maxlength: 255, check: (text) => (text ? null : 'Needed') },
  { key: 'gender', label: 'Gender', width: 'w-24', options: [{ value: 'Male', label: 'Male' }, { value: 'Female', label: 'Female' }], check: (text) => (['Male', 'Female'].includes(text) ? null : 'Male or Female') },
  {
    key: 'date_of_birth', label: 'Date of birth', width: 'w-28',
    clean: (text) => parseTypedDate(text) ?? text.trim(),
    show: (text) => formatDate(text) || text,
    check: (text) => (!/^\d{4}-\d\d-\d\d$/.test(text) ? (text ? 'Not a date' : 'Needed') : text >= today ? 'Must be in the past' : null),
  },
  {
    key: 'phone', label: 'Phone', width: 'w-32', inputmode: 'tel',
    // Excel drops the 0 in front of a mobile number.
    clean: (text) => (/[a-z]/i.test(text) ? text.trim() : cleanPhone(text).replace(/^3\d{9}$/, '0$&')),
    show: formatPhone,
    check: (text) => (text ? (/[a-z]/i.test(text) ? 'Digits only' : phoneProblem(text) || null) : null),
  },
  { key: 'address', label: 'Address', width: 'w-64', maxlength: 1024 },
  { key: 'religion', label: 'Religion', width: 'w-28', maxlength: 255 },
  { key: 'place_of_birth', label: 'Place of birth', width: 'w-32', maxlength: 512 },
] satisfies GridColumn[]).map((column): GridColumn => ({ ...column, lenient: true }))
</script>

<template>
  <div class="min-w-0">
    <PageHeader title="Class details" description="Correct phones, dates of birth and other details of a whole class. You can paste a column from Excel.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Students', to: { name: 'students' } }, { label: 'Class details' }]" /></template>
    </PageHeader>
    <ClassSheet sheet="detail-sheet" caption="Student details" :columns="columns" saved-text="The details are saved." />
  </div>
</template>
