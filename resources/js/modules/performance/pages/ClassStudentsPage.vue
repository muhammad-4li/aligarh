<script setup lang="ts">
import { computed } from 'vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { Card } from '@/components/ui'
import { getClassStudents } from '../api'
import ReportPage from '../components/ReportPage.vue'
import SectionPicker from '../components/SectionPicker.vue'
import StudentReportSheet from '../components/StudentReportSheet.vue'
import { periodText } from '../lib'
import { useReport } from '../useReport'

/** Every student's report of a class, each on a new page. */
const props = defineProps<{ id: number }>()
const { data, loading, error, reload, query, change, dates, sameDates } = useReport((q) => getClassStudents(props.id, { from: q.from, to: q.to, section_id: q.section_id }), () => props.id)
const crumbs = computed(() => (data.value ? [{ label: data.value.class.name, to: { name: 'performance-class', params: { id: props.id }, query: sameDates.value } }] : []))
</script>

<template>
  <ReportPage v-model:dates="dates" title="Student performance reports" :subject="data ? `${data.class.name}: all students` : undefined" :crumbs="crumbs" :loading="loading" :error="error" :period="data?.period" own-pages :empty="!data?.students.length" @retry="reload">
    <template #filters><SectionPicker :class-id="id" :section-id="query.section_id" @change="(section) => change({ section })" /></template>
    <template v-if="data">
      <Card v-if="!data.students.length"><EmptyState title="No students" description="No student was in this class in this period." /></Card>
      <p v-else class="mb-4 text-sm text-muted-foreground print:hidden">{{ data.students.length }} {{ data.students.length === 1 ? 'report' : 'reports' }}. Each student starts on a new page.</p>
      <article v-for="(student, index) in data.students" :key="student.student.id" :class="['mb-6 print:mb-0', index > 0 && 'print-break']">
        <PrintLetterhead title="Student performance report" :subtitle="student.student.name" :meta="[`Session ${data.period.session}`, periodText(data.period)]" />
        <StudentReportSheet :report="student" :rules="data.rules" />
        <PrintFooter />
      </article>
    </template>
  </ReportPage>
</template>
