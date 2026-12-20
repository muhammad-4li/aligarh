<script setup lang="ts">
import { CircleAlert } from '@lucide/vue'
import { Card, CardContent, CardHeader } from '@/components/ui'
import type { AttendanceDay } from '../types'

/** Today's attendance for students and staff, with a clear "not taken yet" when nothing is marked. */
defineProps<{ attendance: { students: AttendanceDay; teachers: AttendanceDay; employees: AttendanceDay } }>()

const rows = [
  { key: 'students', label: 'Students', href: '/student-attendance' },
  { key: 'teachers', label: 'Teachers', href: '/teacher-attendance' },
  { key: 'employees', label: 'Employees', href: '/employee-attendance' },
] as const

function percent(day: AttendanceDay): number {
  return day.marked > 0 ? Math.round((day.present / day.marked) * 100) : 0
}
</script>

<template>
  <Card>
    <CardHeader title="Attendance today" description="Present out of those marked" />
    <CardContent>
      <ul class="grid gap-5">
        <li v-for="row in rows" :key="row.key">
          <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
            <span class="font-medium">{{ row.label }}</span>
            <template v-if="attendance[row.key].marked > 0">
              <span class="tabular-nums text-muted-foreground">
                <strong class="font-semibold text-foreground">{{ attendance[row.key].present }}</strong> present ·
                {{ attendance[row.key].absent }} absent
                <span v-if="attendance[row.key].marked < attendance[row.key].total"> · {{ attendance[row.key].total - attendance[row.key].marked }} not marked</span>
              </span>
            </template>
            <a v-else :href="row.href" class="inline-flex items-center gap-1 text-sm font-medium text-warning hover:underline">
              <CircleAlert class="size-4" aria-hidden="true" />Not taken yet
            </a>
          </div>
          <div
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-label="`${row.label} present today`"
            :aria-valuenow="percent(attendance[row.key])"
            aria-valuemin="0"
            aria-valuemax="100"
          >
            <div class="h-full rounded-full bg-success transition-[width]" :style="{ width: `${percent(attendance[row.key])}%` }" />
          </div>
        </li>
      </ul>
    </CardContent>
  </Card>
</template>
