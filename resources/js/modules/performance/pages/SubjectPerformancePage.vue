<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Badge, Card, CardContent } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { getSubjectReport } from '../api'
import ReportPage from '../components/ReportPage.vue'
import ReportSection from '../components/ReportSection.vue'
import SectionPicker from '../components/SectionPicker.vue'
import StatTile from '../components/StatTile.vue'
import TrendLine from '../components/TrendLine.vue'
import { percent, signed, statuses } from '../lib'
import type { SubjectReport } from '../types'
import { useReport } from '../useReport'

const props = defineProps<{ id: number; subject: number }>()
const { data, loading, error, reload, query, change, dates, sameDates } = useReport(
  (q) => getSubjectReport(props.id, props.subject, { from: q.from, to: q.to, section_id: q.section_id }), () => [props.id, props.subject],
)
const crumbs = computed(() => (data.value ? [{ label: data.value.class.name, to: { name: 'performance-class', params: { id: props.id }, query: sameDates.value } }] : []))
const latest = computed(() => data.value?.exams.at(-1))
const trend = computed(() => (data.value?.exams ?? []).map((exam) => ({ label: exam.name, value: exam.average })))
const highest = (exam: SubjectReport['exams'][number]) => Math.max(1, ...exam.grades.map((row) => row.count))
const mark = (row: SubjectReport['students'][number], exam: number) => row.subject.marks.find((item) => item.exam_id === exam)
</script>

<template>
  <ReportPage v-model:dates="dates" title="Subject analysis" :subject="data ? `${data.subject.name}, ${data.class.name}` : undefined" :crumbs="crumbs" :loading="loading" :error="error" :period="data?.period" :empty="!data?.students.length" @retry="reload">
    <template #filters><SectionPicker :class-id="id" :section-id="query.section_id" @change="(value) => change({ section: value })" /></template>
    <Card v-if="data && !data.students.length"><EmptyState title="No marks yet" description="This subject has no exam or quiz marks in this period." /></Card>
    <Card v-else-if="data" class="print:border-0">
      <CardContent class="grid gap-7 print:gap-5 print:p-px">
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <StatTile label="Average score" :value="percent(data.average)" :note="`${data.students.length} students`" />
          <StatTile label="Pass rate" :value="percent(latest?.pass_rate)" :note="latest?.name" />
          <StatTile label="Highest and lowest" :value="latest && latest.highest !== null ? `${percent(latest.highest)} / ${percent(latest.lowest)}` : '–'" :note="latest?.name" />
          <StatTile label="Quizzes" :value="percent(data.quiz_average)" note="average" />
        </dl>

        <div v-if="data.exams.length" class="grid gap-7 sm:grid-cols-2 print:gap-5">
          <ReportSection title="Average from exam to exam"><TrendLine :points="trend" name="Average of the class" /></ReportSection>
          <ReportSection v-if="latest" :title="`Grades in ${latest.name}`">
            <ul class="grid gap-1.5 text-sm">
              <li v-for="row in latest.grades" :key="row.grade ?? 'none'" class="grid grid-cols-[4rem_minmax(0,1fr)_2rem] items-center gap-3">
                <span>{{ row.grade ?? 'No grade' }}</span>
                <span class="h-3" aria-hidden="true"><span class="block h-full rounded-r-sm bg-primary" :style="{ width: `${(row.count / highest(latest)) * 100}%` }" /></span>
                <span class="text-right font-medium tabular-nums">{{ row.count }}</span>
              </li>
            </ul>
          </ReportSection>
        </div>

        <ReportSection v-if="data.exams.length" title="Exams">
          <div class="overflow-x-auto">
            <table class="print-table">
              <thead><tr><th>Exam</th><th>Date</th><th class="!text-right">Sat</th><th class="!text-right">Absent</th><th class="!text-right">Average</th><th class="!text-right">Highest</th><th class="!text-right">Lowest</th><th class="!text-right">Passed</th></tr></thead>
              <tbody>
                <tr v-for="exam in data.exams" :key="exam.id">
                  <td class="font-medium">{{ exam.name }}</td><td class="whitespace-nowrap">{{ formatDate(exam.date) }}</td>
                  <td class="!text-right">{{ exam.sat }}</td><td class="!text-right">{{ exam.absent }}</td><td class="!text-right">{{ percent(exam.average) }}</td>
                  <td class="!text-right">{{ percent(exam.highest) }}</td><td class="!text-right">{{ percent(exam.lowest) }}</td><td class="!text-right">{{ exam.passed }} ({{ percent(exam.pass_rate) }})</td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>

        <ReportSection title="Students, best first" long>
          <div class="overflow-x-auto print:overflow-visible">
            <table class="print-table">
              <thead><tr><th>Student</th><th v-for="exam in data.exams" :key="exam.id" class="!text-right">{{ exam.name }}</th><th class="!text-right">Change</th><th class="!text-right">Quizzes</th><th class="!text-right">Score</th><th>Result</th></tr></thead>
              <tbody>
                <tr v-for="row in data.students" :key="row.id">
                  <td><RouterLink :to="{ name: 'performance-student', params: { id: row.id }, query: sameDates }" class="font-medium hover:underline">{{ row.name }}</RouterLink></td>
                  <td v-for="exam in data.exams" :key="exam.id" class="!text-right">{{ mark(row, exam.id)?.absent ? 'Absent' : percent(mark(row, exam.id)?.percent) }}</td>
                  <td class="!text-right">{{ row.subject.change === null ? '–' : signed(row.subject.change) }}</td>
                  <td class="!text-right">{{ percent(row.subject.quizzes) }}</td>
                  <td class="!text-right font-semibold">{{ row.subject.score ?? '–' }}</td>
                  <td><Badge v-if="row.subject.status !== 'steady'" :tone="statuses[row.subject.status].tone"><span v-if="statuses[row.subject.status].mark" aria-hidden="true">{{ statuses[row.subject.status].mark }}</span>{{ statuses[row.subject.status].label }}</Badge><template v-else>Steady</template></td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
      </CardContent>
    </Card>
  </ReportPage>
</template>
