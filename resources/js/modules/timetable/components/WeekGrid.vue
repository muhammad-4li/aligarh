<script setup lang="ts">
import { Plus } from '@lucide/vue'
import { computed } from 'vue'
import { cn } from '@/lib/cn'
import { displayFormats, formatTime } from '@/lib/dates'
import { DAYS, type Day, type Period } from '../types'

/** A week as one column per day (Monday to Saturday, and Sunday when it has periods), periods in time order. */
const props = defineProps<{ periods: Period[]; showClass?: boolean; canAdd?: boolean; canEdit?: boolean }>()
defineEmits<{ add: [day: Day]; edit: [period: Period] }>()

const days = computed(() => DAYS.filter((day) => day !== 'Sunday' || props.periods.some((period) => period.day === 'Sunday')))
const byDay = computed(() => Object.fromEntries(days.value.map((day) => [day, props.periods.filter((period) => period.day === day)])) as Record<Day, Period[]>)

/** "08:00" → "8:00"; the end time carries AM/PM: "8:00 to 8:40 AM". */
function clock(time: string | null, withHalf: boolean): string {
  if (!time) return '?'
  const [h, m] = time.split(':').map(Number) as [number, number]
  const text = `${h % 12 || 12}:${String(m).padStart(2, '0')}`
  return withHalf ? `${text} ${h < 12 ? 'AM' : 'PM'}` : text
}
function range(period: Period): string {
  // A school on 24-hour time reads "08:00 to 08:40" (System settings > Display).
  if (displayFormats.time === 'HH:mm') return `${formatTime(period.from_time) || '?'} to ${formatTime(period.to_time) || '?'}`
  const sameHalf = period.from_time && period.to_time && Number(period.from_time.slice(0, 2)) < 12 === Number(period.to_time.slice(0, 2)) < 12
  return `${clock(period.from_time, !sameHalf)} to ${clock(period.to_time, true)}`
}
</script>

<template>
  <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 print:grid-cols-6 print:gap-1">
    <section v-for="day in days" :key="day" class="flex flex-col gap-2 rounded-lg border bg-muted/30 p-2 print:break-inside-avoid" :aria-label="day">
      <h3 class="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">{{ day }}</h3>
      <ol class="grid gap-1.5">
        <li v-for="period in byDay[day]" :key="period.id">
          <component
            :is="canEdit ? 'button' : 'div'"
            :type="canEdit ? 'button' : undefined"
            :class="cn('w-full rounded-md border bg-card px-2.5 py-2 text-left shadow-xs', canEdit && 'transition-colors hover:border-primary focus-visible:outline-2 focus-visible:outline-ring')"
            :aria-label="canEdit ? `Change ${period.subject.name} on ${day}, ${range(period)}` : undefined"
            @click="canEdit && $emit('edit', period)"
          >
            <span class="block text-xs text-muted-foreground tabular-nums">{{ range(period) }}</span>
            <span class="block truncate text-sm font-medium">{{ period.subject.name }}</span>
            <span v-if="showClass && period.class" class="block truncate text-xs text-muted-foreground">{{ period.class.name }} {{ period.section?.name }}</span>
            <span v-else class="block truncate text-xs text-muted-foreground">{{ period.teacher?.name ?? 'No teacher' }}</span>
          </component>
        </li>
      </ol>
      <p v-if="!byDay[day].length && !canAdd" class="px-1 text-xs text-muted-foreground">No periods</p>
      <button
        v-if="canAdd"
        type="button"
        class="flex items-center justify-center gap-1 rounded-md border border-dashed py-1.5 text-xs font-medium text-muted-foreground hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-ring print:hidden"
        :aria-label="`Add a period on ${day}`"
        @click="$emit('add', day)"
      >
        <Plus class="size-3.5" aria-hidden="true" />Add
      </button>
    </section>
  </div>
</template>
