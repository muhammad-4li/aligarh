<script setup lang="ts">
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { formatDate } from '@/lib/dates'
import type { StudentProfile } from '../types'
import { formatPhone } from '@/lib/contact'

/** The admission form as printed from the classic profile. Only visible when printing. */
defineProps<{ student: StudentProfile }>()
</script>

<template>
  <section class="hidden text-[12pt] text-black print:block" aria-hidden="true">
    <PrintLetterhead title="Admission form" :subtitle="student.gr_no ? `GR no. ${student.gr_no}` : undefined" :meta="[student.date_of_admission ? `Admitted ${formatDate(student.date_of_admission)}` : '']" />
    <div class="flex gap-6">
      <table class="w-full border-collapse">
        <tbody class="[&_td]:border-b [&_td]:border-black [&_td]:py-1.5 [&_th]:w-56 [&_th]:py-1.5 [&_th]:text-left [&_th]:font-semibold">
          <tr><th>Student's name</th><td class="uppercase">{{ student.name }}</td></tr>
          <tr><th>{{ student.gender === 'Male' ? 'S/O' : 'D/O' }}</th><td class="uppercase">{{ student.father_name }}</td></tr>
          <tr><th>Address</th><td>{{ student.address }}</td></tr>
          <tr><th>Phone</th><td>{{ formatPhone(student.phone) }}</td></tr>
          <tr><th>Date of birth (in figures)</th><td>{{ formatDate(student.date_of_birth, 'DD/MM/YYYY') }}</td></tr>
          <tr><th>Date of birth (in words)</th><td>{{ student.date_of_birth_in_words }}</td></tr>
          <tr><th>Place of birth</th><td>{{ student.place_of_birth }}</td></tr>
          <tr><th>Religion</th><td>{{ student.religion }}</td></tr>
          <tr><th>Name of father/guardian</th><td>{{ student.guardian?.name }} <span v-if="student.guardian?.relation">({{ student.guardian.relation }})</span></td></tr>
          <tr><th>Father's/guardian's occupation</th><td>{{ student.guardian?.profession }}</td></tr>
          <tr><th>School last attended</th><td>{{ student.last_school }}</td></tr>
          <tr><th>Seeking admission in class</th><td>{{ student.seeking_class }}</td></tr>
          <tr><th>Admitted in</th><td>{{ student.class?.name }} {{ student.section?.name }}</td></tr>
          <tr><th>GR no.</th><td>{{ student.gr_no }}</td></tr>
          <tr><th>Date of admission</th><td>{{ formatDate(student.date_of_admission, 'DD/MM/YYYY') }}</td></tr>
          <tr><th>Receipt no.</th><td>{{ student.receipt_no }}</td></tr>
        </tbody>
      </table>
      <div class="grid size-36 shrink-0 place-items-center border border-black text-sm">
        <img v-if="student.photo_url" :src="student.photo_url" alt="" class="size-full object-cover" />
        <span v-else>Photo</span>
      </div>
    </div>
    <template v-if="student.guardian?.siblings.length">
      <p class="mt-6 font-semibold">Siblings studying in this school</p>
      <table class="mt-2 w-full border-collapse border border-black [&_td]:border [&_td]:border-black [&_td]:px-2 [&_th]:border [&_th]:border-black [&_th]:px-2 [&_th]:text-left">
        <thead><tr><th>S.No</th><th>Name</th><th>Class</th><th>GR no.</th></tr></thead>
        <tbody>
          <tr v-for="(sibling, index) in student.guardian.siblings" :key="sibling.id"><td>{{ index + 1 }}</td><td>{{ sibling.name }}</td><td>{{ sibling.class }}</td><td>{{ sibling.gr_no }}</td></tr>
        </tbody>
      </table>
    </template>
    <div class="mt-20 grid grid-cols-3 gap-8 text-center">
      <p class="border-t border-black pt-1">Signature of parent/guardian</p>
      <p class="border-t border-black pt-1">Signature of accountant</p>
      <p class="border-t border-black pt-1">Signature of principal</p>
    </div>
    <PrintFooter class="mt-8" />
  </section>
</template>
