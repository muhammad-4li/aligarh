<script setup lang="ts">
import { Files } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card, CardContent } from '@/components/ui'
import { getClassReport } from '../api'
import AverageBars from '../components/AverageBars.vue'
import BandSpread from '../components/BandSpread.vue'
import HeatTable from '../components/HeatTable.vue'
import ReportPage from '../components/ReportPage.vue'
import ReportSection from '../components/ReportSection.vue'
import SectionPicker from '../components/SectionPicker.vue'
import StatTile from '../components/StatTile.vue'
import TrendLine from '../components/TrendLine.vue'
import { percent, scoreNote } from '../lib'
import { useReport } from '../useReport'

const props = defineProps<{ id: number }>()
const { data, loading, error, reload, query, change, dates, sameDates } = useReport((q) => getClassReport(props.id, { from: q.from, to: q.to, section_id: q.section_id }), () => props.id)
const section = computed(() => (query.value.section_id ? { section: query.value.section_id } : {}))
const bars = computed(() => [...(data.value?.subjects ?? [])].sort((a, b) => (b.average ?? -1) - (a.average ?? -1)).map((row) => ({
  key: row.id, label: row.name, value: row.average, note: `${row.strong} strong, ${row.needs_work} ${row.needs_work === 1 ? 'needs' : 'need'} work`,
})))
const trend = computed(() => (data.value?.exams ?? []).map((exam) => ({ label: exam.name, value: exam.average })))
const help = computed(() => data.value?.bands.find((band) => band.key === 'needs_support')?.count ?? 0)
const studentTo = (id: number) => ({ name: 'performance-student', params: { id }, query: sameDates.value })
const subjectTo = (subject: number) => ({ name: 'performance-subject', params: { id: props.id, subject }, query: { ...sameDates.value, ...section.value } })
</script>

<template>
  <ReportPage v-model:dates="dates" title="Class performance" :subject="data?.class.name" :loading="loading" :error="error" :period="data?.period" landscape :empty="!data?.students.length" @retry="reload">
    <template #filters>
      <SectionPicker :class-id="id" :section-id="query.section_id" @change="(value) => change({ section: value })" />
      <Button as-child variant="outline"><RouterLink :to="{ name: 'performance-class-students', params: { id }, query: { ...sameDates, ...section } }"><Files aria-hidden="true" />All student reports</RouterLink></Button>
    </template>
    <Card v-if="data && !data.students.length"><EmptyState title="No students" description="No student was in this class in this period." /></Card>
    <Card v-else-if="data" class="print:border-0">
      <CardContent class="grid gap-7 print:gap-5 print:p-px">
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <StatTile label="Average score" :value="data.average === null ? '–' : String(data.average)" note="of 100" />
          <StatTile label="Students" :value="String(data.students.length)" :note="`${help} ${help === 1 ? 'needs' : 'need'} support`" />
          <StatTile label="Attendance" :value="percent(data.attendance)" />
          <StatTile label="Latest exam" :value="percent(data.exams.at(-1)?.average)" :note="data.exams.at(-1)?.name ?? 'No exams in this period'" />
        </dl>
        <div class="grid gap-7 lg:grid-cols-2 print:grid-cols-2">
          <ReportSection title="Subjects, best average first" :note="bars.length ? undefined : 'No exam or quiz marks in this period.'"><AverageBars :rows="bars" /></ReportSection>
          <div class="grid content-start gap-7 print:gap-5">
            <ReportSection title="How the students are doing"><BandSpread :counts="data.bands" /></ReportSection>
            <ReportSection v-if="data.exams.length" title="Class average from exam to exam"><TrendLine :points="trend" name="Class average" class="max-w-md" /></ReportSection>
          </div>
        </div>
        <ReportSection v-if="data.subjects.length" title="Every student, subject by subject" note="▲ strong   ▼ needs work   Abs: missed every paper. Figures are scores out of 100." long>
          <HeatTable :report="data" :to="studentTo" :subject-to="subjectTo" />
        </ReportSection>
        <p class="text-xs text-muted-foreground">{{ scoreNote(data.rules.student_weights) }} A part with no data is left out.</p>
      </CardContent>
    </Card>
  </ReportPage>
</template>
