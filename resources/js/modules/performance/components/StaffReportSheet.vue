<script setup lang="ts">
import { computed } from 'vue'
import { Card, CardContent } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { percent, scoreNote, signed, staffParts } from '../lib'
import type { PerformanceRules, StaffPerformance } from '../types'
import PercentColumns from './PercentColumns.vue'
import RatingBars from './RatingBars.vue'
import RemarksList from './RemarksList.vue'
import ReportSection from './ReportSection.vue'
import ScoreRing from './ScoreRing.vue'
import SignatureLines from './SignatureLines.vue'
import StatTile from './StatTile.vue'

/** One teacher's (T1) or employee's (T2) performance report. On paper it is made smaller to fit one A4 page. */
const props = defineProps<{ report: StaffPerformance; rules: PerformanceRules }>()
const teacher = computed(() => props.report.person.kind === 'teacher')
const tiles = computed(() => {
  const { attendance, appraisal, teaching, records } = props.report
  const first = [
    { label: 'Appraisal', value: appraisal ? `${appraisal.average.toFixed(1)} / 5` : '–', note: appraisal ? `${appraisal.count} ${appraisal.count === 1 ? 'appraisal' : 'appraisals'}` : 'Not appraised yet' },
    { label: 'Attendance', value: percent(attendance?.percent), note: attendance ? `${attendance.absent} absent, ${attendance.leave} on leave` : 'Not marked yet' },
  ]
  if (!teaching) return [...first, { label: 'Absent without leave', value: attendance ? String(attendance.absent) : '–', note: 'days' }, { label: 'On leave', value: attendance ? String(attendance.leave) : '–', note: 'days' }]
  return [
    ...first,
    { label: 'Results of their subjects', value: percent(teaching.average), note: teaching.average === null ? 'No marks yet' : teaching.others === null ? `${percent(teaching.pass_rate)} passed` : `Same classes otherwise ${percent(teaching.others)}` },
    { label: 'Records kept', value: percent(records?.percent), note: records?.percent === null ? 'Nothing due yet' : 'Marks, quizzes, ratings' },
  ]
})
const months = computed(() => (props.report.attendance?.months ?? []).map((month) => ({
  label: formatDate(`${month.month}-01`, 'MMM'), percent: month.percent, hint: `${formatDate(`${month.month}-01`, 'MMMM YYYY')}: ${month.present} present, ${month.absent} absent, ${month.leave} on leave`,
})))
const busiest = computed(() => Math.max(1, ...(props.report.teaching?.days ?? []).map((row) => row.periods)))
const records = computed(() => {
  const kept = props.report.records
  if (!kept) return []
  return [
    ...(kept.marks ? [{ label: 'Marks entered', done: kept.marks.done, expected: kept.marks.expected, unit: 'papers' }] : []),
    ...(kept.quizzes ? [{ label: 'Quizzes held', done: kept.quizzes.done, expected: kept.quizzes.expected, unit: `subjects, ${kept.quizzes.held} in all` }] : []),
    ...(kept.reviews ? [{ label: 'Monthly ratings', done: kept.reviews.done, expected: kept.reviews.expected, unit: 'filled in' }] : []),
  ]
})
const weights = computed(() => (teacher.value ? props.rules.teacher_weights : props.rules.employee_weights))
const missing = computed(() => (teacher.value ? 'A score needs an appraisal or marks in their subjects.' : 'A score needs an appraisal.'))
</script>

<template>
  <Card class="print:[zoom:0.77] print:border-0">
    <CardContent class="grid gap-7 print:gap-4 print:p-px">
      <div class="flex flex-wrap items-center gap-5">
        <StudentAvatar :name="report.person.name" :photo-url="report.person.photo_url" class="size-20 text-xl print:size-16" />
        <div class="min-w-0 flex-1 basis-40">
          <h2 class="text-xl font-semibold tracking-tight">{{ report.person.name }}</h2>
          <p class="mt-0.5 text-sm">{{ report.person.job ?? (teacher ? 'Teacher' : 'Employee') }}</p>
          <p v-if="report.person.joined" class="text-sm text-muted-foreground">Joined {{ formatDate(report.person.joined) }}</p>
        </div>
        <ScoreRing :score="report.score" :band="report.band" />
      </div>

      <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4 print:gap-2"><StatTile v-for="tile in tiles" :key="tile.label" v-bind="tile" /></dl>

      <ReportSection v-if="report.teaching" title="Results of their subjects" :note="report.teaching.subjects.length ? 'Each subject beside the same class in the subjects of other teachers, so nobody is marked down for a weak class.' : 'No exam or quiz marks in this period.'">
        <div v-if="report.teaching.subjects.length" class="overflow-x-auto">
          <table class="print-table">
            <thead><tr><th>Subject</th><th>Class</th><th class="!text-right">Students</th><th class="!text-right">Average</th><th class="!text-right">Other subjects</th><th class="!text-right">Difference</th><th class="!text-right">Passed</th><th class="!text-right">Last two exams</th></tr></thead>
            <tbody>
              <tr v-for="row in report.teaching.subjects" :key="row.id">
                <td class="font-medium">{{ row.name }}</td><td>{{ row.class }}</td><td class="!text-right">{{ row.students }}</td>
                <td class="!text-right font-semibold">{{ percent(row.average) }}</td><td class="!text-right">{{ percent(row.others) }}</td>
                <td class="!text-right whitespace-nowrap">
                  <template v-if="row.others === null">–</template>
                  <template v-else>{{ signed(row.average - row.others) }}<span v-if="Math.round(row.average - row.others)" class="ml-1 text-[0.7em]" :class="row.average > row.others ? 'text-success' : 'text-danger'" aria-hidden="true">{{ row.average > row.others ? '▲' : '▼' }}</span></template>
                </td>
                <td class="!text-right">{{ percent(row.pass_rate) }}</td>
                <td class="!text-right whitespace-nowrap">{{ row.before === null ? percent(row.now) : `${percent(row.before)} to ${percent(row.now)}` }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </ReportSection>

      <div class="grid gap-7 sm:grid-cols-2 print:gap-5">
        <div class="grid content-start gap-7 print:gap-4">
          <ReportSection title="Attendance by month" :note="months.length ? undefined : 'Not marked in this period.'"><PercentColumns v-if="months.length" :columns="months" :limit="rules.attendance.low" /></ReportSection>
          <ReportSection v-if="report.teaching" title="Periods a week" :note="report.teaching.periods ? `${report.teaching.periods} on the timetable${report.teaching.periods_average === null ? '' : `; teachers have ${Math.round(report.teaching.periods_average)} on average`}.` : 'Not on the timetable.'">
            <ul v-if="report.teaching.periods" class="grid gap-1.5 text-sm print:gap-1">
              <li v-for="row in report.teaching.days" :key="row.day" class="grid grid-cols-[6rem_minmax(0,1fr)_1.5rem] items-center gap-3">
                <span>{{ row.day }}</span>
                <span class="h-2.5" aria-hidden="true"><span class="block h-full rounded-r-sm bg-primary" :style="{ width: `${(row.periods / busiest) * 100}%` }" /></span>
                <span class="text-right font-medium tabular-nums">{{ row.periods }}</span>
              </li>
            </ul>
          </ReportSection>
        </div>
        <div class="grid content-start gap-7 print:gap-4">
          <ReportSection title="Appraisal" :note="report.appraisal ? undefined : 'Not appraised in this period.'">
            <template v-if="report.appraisal">
              <RatingBars :points="report.appraisal.points" />
              <blockquote v-if="report.appraisal.comment" class="mt-3 border-l-2 border-gold-500 pl-3 text-sm">
                {{ report.appraisal.comment.text }}
                <span class="block text-xs text-muted-foreground">Comment, {{ formatDate(report.appraisal.comment.date) }}</span>
              </blockquote>
              <p v-if="report.appraisal.history.length > 1" class="mt-3 text-xs text-muted-foreground">{{ report.appraisal.history.map((row) => `${formatDate(row.date)}: ${row.average.toFixed(1)}`).join(' · ') }}</p>
            </template>
          </ReportSection>
          <ReportSection v-if="records.length" title="Records kept">
            <dl class="grid gap-1.5 text-sm print:gap-1">
              <div v-for="row in records" :key="row.label" class="flex justify-between gap-4 border-b pb-1.5 last:border-0 print:pb-1"><dt>{{ row.label }}</dt><dd class="text-right"><strong class="font-semibold">{{ row.done }} of {{ row.expected }}</strong> <span class="text-muted-foreground">{{ row.unit }}</span></dd></div>
            </dl>
          </ReportSection>
        </div>
      </div>

      <ReportSection title="Remarks and suggestions" note="Written by the system from the figures above."><RemarksList :remarks="report.remarks" /></ReportSection>
      <p class="text-xs text-muted-foreground">{{ report.score === null ? missing : scoreNote(weights, report.parts, staffParts) }}<template v-if="teacher"> Subjects count for the teacher who has them today.</template></p>
      <SignatureLines :people="[teacher ? 'Teacher' : 'Employee', 'Principal']" />
    </CardContent>
  </Card>
</template>
