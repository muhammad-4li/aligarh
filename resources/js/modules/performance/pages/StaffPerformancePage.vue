<script setup lang="ts">
import { Star } from '@lucide/vue'
import { computed, ref } from 'vue'
import { Button } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { getStaffReport } from '../api'
import AppraisalDialog from '../components/AppraisalDialog.vue'
import ReportPage from '../components/ReportPage.vue'
import StaffReportSheet from '../components/StaffReportSheet.vue'
import type { StaffKind } from '../types'
import { useReport } from '../useReport'

/** One teacher's or employee's report, where they can also be appraised. */
const props = defineProps<{ kind: StaffKind; id: number }>()
const auth = useAuthStore()
const { data, loading, error, reload, dates, sameDates } = useReport((query) => getStaffReport(props.kind, props.id, { from: query.from, to: query.to }), () => [props.kind, props.id])
const title = computed(() => (props.kind === 'teacher' ? 'Teacher performance report' : 'Employee performance report'))
const crumbs = computed(() => [{ label: props.kind === 'teacher' ? 'Teachers' : 'Employees', to: { name: `performance-${props.kind}s`, query: sameDates.value } }])
const appraising = ref(false)
const canAppraise = computed(() => auth.can('staff-appraisals.make'))
</script>

<template>
  <ReportPage v-model:dates="dates" :title="title" :subject="data?.staff.person.name" :crumbs="crumbs" :loading="loading" :error="error" :period="data?.period" @retry="reload">
    <template v-if="canAppraise && data" #filters><Button variant="outline" @click="appraising = true"><Star aria-hidden="true" />Appraise</Button></template>
    <StaffReportSheet v-if="data" :report="data.staff" :rules="data.rules" />
  </ReportPage>
  <AppraisalDialog v-if="canAppraise && data" v-model:open="appraising" :kind="kind" :person-id="id" :name="data.staff.person.name" @changed="reload" />
</template>
