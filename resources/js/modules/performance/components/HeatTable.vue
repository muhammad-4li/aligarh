<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import { bands, percent, statuses } from '../lib'
import type { ClassReport, SubjectStatus } from '../types'

/** Every student against every subject. Strong and weak cells carry a colour and a mark. */
const props = defineProps<{ report: ClassReport; to: (id: number) => RouteLocationRaw; subjectTo: (id: number) => RouteLocationRaw }>()
const rows = computed(() => props.report.students.map((student) => ({ ...student, cells: new Map(student.subjects.map((cell) => [cell.id, cell])) })))
const cellClass: Record<SubjectStatus, string> = { strong: 'bg-success-soft', needs_work: 'bg-danger-soft font-semibold', absent: 'text-muted-foreground', steady: '' }
</script>

<template>
  <div class="relative overflow-x-auto print:overflow-visible">
    <table class="w-full border-collapse text-sm print:text-[8.5pt]">
      <thead>
        <tr class="border-b align-bottom text-xs text-muted-foreground">
          <th scope="col" class="sticky left-0 z-10 min-w-40 bg-card py-2 pr-3 text-left font-medium print:static print:min-w-0">Student</th>
          <th v-for="subject in report.subjects" :key="subject.id" scope="col" class="max-w-28 px-1.5 py-2 text-center font-medium print:px-1"><RouterLink :to="subjectTo(subject.id)" class="hover:underline">{{ subject.name }}</RouterLink></th>
          <th scope="col" class="px-1.5 py-2 text-center font-medium">Attendance</th>
          <th scope="col" class="px-1.5 py-2 text-center font-medium">Score</th>
          <th scope="col" class="py-2 pl-2 text-left font-medium">Result</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="row.id" class="border-b">
          <th scope="row" class="sticky left-0 z-10 bg-card py-1.5 pr-3 text-left font-medium print:static print:py-1"><RouterLink :to="to(row.id)" class="hover:underline">{{ row.name }}</RouterLink></th>
          <td v-for="subject in report.subjects" :key="subject.id" class="border-x border-card px-1.5 py-1.5 text-center whitespace-nowrap print:px-1 print:py-1" :class="row.cells.has(subject.id) && cellClass[row.cells.get(subject.id)!.status]">
            <template v-if="row.cells.has(subject.id)">
              {{ row.cells.get(subject.id)!.score ?? 'Abs' }}<span v-if="statuses[row.cells.get(subject.id)!.status].mark" class="ml-0.5 text-[0.65em]" :class="row.cells.get(subject.id)!.status === 'strong' ? 'text-success' : 'text-danger'" aria-hidden="true">{{ statuses[row.cells.get(subject.id)!.status].mark }}</span>
              <span class="sr-only">, {{ statuses[row.cells.get(subject.id)!.status].label }}</span>
            </template>
            <template v-else>–</template>
          </td>
          <td class="px-1.5 py-1.5 text-center">{{ percent(row.parts.attendance) }}</td>
          <td class="px-1.5 py-1.5 text-center font-semibold">{{ row.score ?? '–' }}</td>
          <td class="py-1.5 pl-2 whitespace-nowrap">{{ row.band ? bands[row.band].label : 'Not enough data' }}</td>
        </tr>
      </tbody>
      <tfoot>
        <tr class="text-xs text-muted-foreground">
          <th scope="row" class="sticky left-0 bg-card py-2 pr-3 text-left font-medium print:static">Average</th>
          <td v-for="subject in report.subjects" :key="subject.id" class="px-1.5 py-2 text-center">{{ subject.average === null ? '–' : Math.round(subject.average) }}</td>
          <td class="px-1.5 py-2 text-center">{{ percent(report.attendance) }}</td>
          <td class="px-1.5 py-2 text-center">{{ report.average ?? '–' }}</td>
          <td />
        </tr>
      </tfoot>
    </table>
  </div>
</template>
