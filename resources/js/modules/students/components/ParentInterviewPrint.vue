<script setup lang="ts">
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { formatMoney } from '@/lib/money'
import type { ParentInterviewInput } from '../types'

/** The parent interview on paper: answers in clear rows instead of form fields, with signature lines. */
defineProps<{ form: ParentInterviewInput; student: { name: string } }>()
const blank = (value: string | number | null | undefined) => (value === null || value === undefined || value === '' ? '—' : String(value))
</script>

<template>
  <section class="hidden text-black print:block" aria-hidden="true">
    <PrintLetterhead title="Parent interview" :subtitle="student.name" />
    <h2 class="mb-1 text-sm font-bold tracking-wide text-[#0B2A4A] uppercase">Parents</h2>
    <table class="print-table mb-4">
      <tbody>
        <tr><th class="w-1/5">Father's education</th><td class="w-[30%]">{{ blank(form.father_qualification) }}</td><th class="w-1/5">Mother's education</th><td>{{ blank(form.mother_qualification) }}</td></tr>
        <tr><th>Father's work</th><td>{{ blank(form.father_occupation) }}</td><th>Mother's work</th><td>{{ blank(form.mother_occupation) }}</td></tr>
        <tr><th>Father's other job</th><td>{{ blank(form.other_job_father) }}</td><th>Mother's other job</th><td>{{ blank(form.other_job_mother) }}</td></tr>
        <tr><th>Family income each month</th><td colspan="3">{{ form.monthly_income ? formatMoney(form.monthly_income) : '—' }}</td></tr>
      </tbody>
    </table>
    <h2 class="mb-1 text-sm font-bold tracking-wide text-[#0B2A4A] uppercase">Family</h2>
    <table class="print-table mb-4">
      <tbody>
        <tr><th class="w-1/5">Family structure</th><td class="w-[30%]">{{ blank(form.family_structure) }}</td><th class="w-1/5">Parents</th><td>{{ blank(form.parents_living) }}</td></tr>
        <tr><th>Sons</th><td>{{ form.boys }}</td><th>Daughters</th><td>{{ form.girls }}</td></tr>
      </tbody>
    </table>
    <h2 class="mb-1 text-sm font-bold tracking-wide text-[#0B2A4A] uppercase">Questions</h2>
    <table class="print-table mb-4">
      <thead><tr><th class="w-8">#</th><th class="w-1/2">Question</th><th>Answer</th></tr></thead>
      <tbody>
        <tr v-for="(row, index) in form.questions" :key="`q${index}`"><td>{{ index + 1 }}</td><td>{{ row.q }}</td><td>{{ blank(row.a) }}</td></tr>
        <tr v-for="(row, index) in form.questions_montessori.filter((item) => item.a)" :key="`m${index}`"><td>M{{ index + 1 }}</td><td>{{ row.q }}</td><td>{{ row.a }}</td></tr>
      </tbody>
    </table>
    <h2 class="mb-1 text-sm font-bold tracking-wide text-[#0B2A4A] uppercase">Remarks</h2>
    <p class="min-h-16 rounded-sm border border-neutral-400 p-2 text-sm whitespace-pre-line">{{ form.remarks || ' ' }}</p>
    <div class="mt-16 grid grid-cols-3 gap-8 text-center text-[9pt]">
      <p class="border-t border-black pt-1">Father / guardian</p>
      <p class="border-t border-black pt-1">Interviewed by</p>
      <p class="border-t border-black pt-1">Principal</p>
    </div>
    <PrintFooter />
  </section>
</template>
