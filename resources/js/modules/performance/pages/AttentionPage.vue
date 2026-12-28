<script setup lang="ts">
import { CircleCheck } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Card, CardContent } from '@/components/ui'
import { getAttention } from '../api'
import ClassPicker from '../components/ClassPicker.vue'
import ReportPage from '../components/ReportPage.vue'
import ReportSection from '../components/ReportSection.vue'
import { percent } from '../lib'
import { useReport } from '../useReport'

/** Students who need help (S3), most urgent first, with why and what to do. */
const { data, loading, error, reload, query, change, dates, sameDates } = useReport((q) => getAttention({ from: q.from, to: q.to, class_id: q.class_id }))
const groups = computed(() => [
  { title: 'Act now', note: 'A low overall score, or more than one warning sign.', students: (data.value?.students ?? []).filter((row) => row.level === 'urgent') },
  { title: 'Keep an eye on', note: 'The overall score is not low, but there is a warning sign.', students: (data.value?.students ?? []).filter((row) => row.level === 'watch') },
].filter((group) => group.students.length))
</script>

<template>
  <ReportPage v-model:dates="dates" title="Students who need attention" :loading="loading" :error="error" :period="data?.period" :empty="!data?.students.length" @retry="reload">
    <template #filters><ClassPicker :class-id="query.class_id" @change="(value) => change({ class: value })" /></template>
    <Card v-if="data && !data.students.length">
      <EmptyState :icon="CircleCheck" title="No one stands out" :description="data.looked_at ? `None of the ${data.looked_at} students shows a warning sign in this period.` : 'There are no students in this period.'" />
    </Card>
    <Card v-else-if="data" class="print:border-0">
      <CardContent class="grid gap-7 print:gap-5 print:p-px">
        <p class="text-sm">{{ data.students.length }} of {{ data.looked_at }} students show a warning sign: a low score, attendance under {{ data.rules.attendance.low }}%, two or more weak subjects, a falling exam result, a missed exam or low ratings.</p>
        <ReportSection v-for="group in groups" :key="group.title" :title="`${group.title} (${group.students.length})`" :note="group.note" long>
          <div class="overflow-x-auto print:overflow-visible">
            <table class="print-table">
              <thead><tr><th class="w-[24%]">Student</th><th class="!text-right">Score</th><th class="!text-right">Attendance</th><th>Why</th><th class="w-[26%]">What to do</th></tr></thead>
              <tbody>
                <tr v-for="row in group.students" :key="row.id">
                  <td><RouterLink :to="{ name: 'performance-student', params: { id: row.id }, query: sameDates }" class="font-medium hover:underline">{{ row.name }}</RouterLink><span class="block text-xs text-muted-foreground">{{ row.class }}</span></td>
                  <td class="!text-right font-semibold">{{ row.score ?? '–' }}</td>
                  <td class="!text-right">{{ percent(row.attendance) }}</td>
                  <td class="min-w-56"><span v-for="reason in row.reasons" :key="reason.text" class="block">{{ reason.text }}</span></td>
                  <td class="min-w-48">{{ row.suggestion ?? '–' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
      </CardContent>
    </Card>
  </ReportPage>
</template>
