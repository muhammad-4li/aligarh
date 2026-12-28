<script setup lang="ts">
import { computed } from 'vue'
import { getStudentReport } from '../api'
import ReportPage from '../components/ReportPage.vue'
import StudentReportSheet from '../components/StudentReportSheet.vue'
import { useReport } from '../useReport'

const props = defineProps<{ id: number }>()
const { data, loading, error, reload, dates, sameDates } = useReport((query) => getStudentReport(props.id, { from: query.from, to: query.to }), () => props.id)
const crumbs = computed(() => {
  const group = data.value?.student.student.class
  return group ? [{ label: group.name, to: { name: 'performance-class', params: { id: group.id }, query: sameDates.value } }] : []
})
</script>

<template>
  <ReportPage v-model:dates="dates" title="Student performance report" :subject="data?.student.student.name" :crumbs="crumbs" :loading="loading" :error="error" :period="data?.period" @retry="reload">
    <StudentReportSheet v-if="data" :report="data.student" :rules="data.rules" />
  </ReportPage>
</template>
