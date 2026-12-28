<script setup lang="ts">
import { computed } from 'vue'
import { Card, CardContent } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import StudentAvatar from '@/modules/students/components/StudentAvatar.vue'
import { exact, percent, scoreNote } from '../lib'
import type { PerformanceRules, StudentPerformance } from '../types'
import PercentColumns from './PercentColumns.vue'
import RatingBars from './RatingBars.vue'
import RemarksList from './RemarksList.vue'
import ReportSection from './ReportSection.vue'
import ScoreRing from './ScoreRing.vue'
import SignatureLines from './SignatureLines.vue'
import StatTile from './StatTile.vue'
import SubjectBars from './SubjectBars.vue'
import TrendLine from './TrendLine.vue'

/** One student's performance report (S1), as it is read on screen. On paper it is made smaller to fit one A4 page. */
const props = defineProps<{ report: StudentPerformance; rules: PerformanceRules }>()
const student = computed(() => props.report.student)
const place = computed(() => [student.value.gr_no && `GR ${student.value.gr_no}`, [student.value.class.name, student.value.section?.name].filter(Boolean).join(' ')].filter(Boolean).join(' · '))
const list = (names: string[]) => names.join(', ')
const strong = computed(() => list(props.report.subjects.filter((row) => row.status === 'strong').sort((a, b) => b.score! - a.score!).map((row) => row.name)))
const weak = computed(() => list(props.report.subjects.filter((row) => row.status === 'needs_work').sort((a, b) => a.score! - b.score!).map((row) => row.name)))
const tiles = computed(() => {
  const { parts, quizzes, attendance, reviews, exams } = props.report
  return [
    { label: 'Exams', value: exact(parts.exams), note: exams.length ? `${exams.length} ${exams.length === 1 ? 'exam' : 'exams'}` : 'No marks yet' },
    { label: 'Quizzes', value: percent(parts.quizzes), note: quizzes.taken + quizzes.missed ? `${quizzes.taken} taken, ${quizzes.missed} missed` : 'No quizzes yet' },
    { label: 'Attendance', value: percent(parts.attendance), note: attendance ? `${attendance.absent} absent, ${attendance.leave} on leave` : 'Not marked yet' },
    { label: 'Teacher rating', value: reviews ? `${reviews.average.toFixed(1)} / 5` : '–', note: reviews ? `${reviews.months} ${reviews.months === 1 ? 'month' : 'months'}` : 'Not rated yet' },
  ]
})
const trend = computed(() => props.report.exams.map((exam) => ({ label: exam.name, value: exam.percent, average: exam.class_average })))
const months = computed(() => (props.report.attendance?.months ?? []).map((month) => ({
  label: formatDate(`${month.month}-01`, 'MMM'), percent: month.percent, hint: `${formatDate(`${month.month}-01`, 'MMMM YYYY')}: ${month.present} present, ${month.absent} absent, ${month.leave} on leave`,
})))
</script>

<template>
  <Card class="print:[zoom:0.77] print:border-0">
    <CardContent class="grid gap-7 print:gap-3 print:p-px">
      <div class="flex flex-wrap items-center gap-5">
        <StudentAvatar :name="student.name" :photo-url="student.photo_url" class="size-20 text-xl print:size-16" />
        <div class="min-w-0 flex-1 basis-40">
          <h2 class="text-xl font-semibold tracking-tight">{{ student.name }}</h2>
          <p class="mt-0.5 text-sm">{{ place }}</p>
          <p v-if="student.father_name" class="text-sm text-muted-foreground">Father: {{ student.father_name }}</p>
        </div>
        <ScoreRing :score="report.score" :band="report.band" />
      </div>

      <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4 print:gap-2">
        <StatTile v-for="tile in tiles" :key="tile.label" v-bind="tile" />
      </dl>

      <ReportSection title="Subjects" :note="report.subjects.length ? undefined : 'No exam or quiz marks in this period.'">
        <template v-if="report.subjects.length">
          <p class="mb-3 text-sm print:mb-2"><strong class="font-semibold">Strong in:</strong> {{ strong || 'none yet' }}. <strong class="font-semibold">Needs work in:</strong> {{ weak || 'none' }}.</p>
          <SubjectBars :subjects="report.subjects" />
        </template>
      </ReportSection>

      <div v-if="trend.length || months.length" class="grid gap-7 sm:grid-cols-2 print:gap-5">
        <ReportSection v-if="trend.length" title="Exam by exam">
          <TrendLine :points="trend" :name="student.name" />
          <table class="mt-3 w-full text-xs">
            <thead><tr class="border-b text-left text-muted-foreground"><th class="py-1 font-medium">Exam</th><th class="py-1 pl-2 text-right whitespace-nowrap font-medium">Marks</th><th class="py-1 pl-2 text-right whitespace-nowrap font-medium">Result</th><th class="py-1 pl-2 text-right whitespace-nowrap font-medium">Grade</th></tr></thead>
            <tbody>
              <tr v-for="exam in report.exams" :key="exam.id" class="border-b last:border-0">
                <td class="py-1 pr-2">{{ exam.name }}</td>
                <td class="py-1 pl-2 text-right whitespace-nowrap">{{ exam.absent ? 'Absent' : `${exam.obtained} / ${exam.total}` }}</td>
                <td class="py-1 pl-2 text-right whitespace-nowrap">{{ exact(exam.percent) }}</td>
                <td class="py-1 pl-2 text-right whitespace-nowrap">{{ exam.grade ?? '–' }}</td>
              </tr>
            </tbody>
          </table>
        </ReportSection>
        <div class="grid content-start gap-7 print:gap-4">
          <ReportSection v-if="months.length" title="Attendance by month"><PercentColumns :columns="months" :limit="rules.attendance.low" /></ReportSection>
          <ReportSection v-if="report.reviews" title="Teacher ratings">
            <RatingBars :points="report.reviews.points" />
            <blockquote v-if="report.reviews.comment" class="mt-3 border-l-2 border-gold-500 pl-3 text-sm">
              {{ report.reviews.comment.text }}
              <span class="block text-xs text-muted-foreground">Teacher's comment, {{ formatDate(`${report.reviews.comment.month}-01`, 'MMMM YYYY') }}</span>
            </blockquote>
          </ReportSection>
        </div>
      </div>

      <ReportSection title="Remarks and suggestions" note="Written by the system from the figures above."><RemarksList :remarks="report.remarks" /></ReportSection>

      <p class="text-xs text-muted-foreground">{{ report.score === null ? 'A score needs marks from at least one exam or quiz.' : scoreNote(rules.student_weights, report.parts) }}</p>
      <SignatureLines :people="['Class teacher', 'Principal', 'Parent or guardian']" />
    </CardContent>
  </Card>
</template>
