<script setup lang="ts">
import { Plus, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import { cn } from '@/lib/cn'
import { buildMatrix, ordinal, periodRange } from '../lib'
import type { Day, Period } from '../types'

/**
 * A week as a timetable grid: days down the side, periods across the top with their usual times,
 * breaks where most days have one. Each subject keeps one colour, so the week reads at a glance.
 * The same grid prints (A4 landscape) as the school's timetable.
 */
const props = defineProps<{ periods: Period[]; showClass?: boolean; canAdd?: boolean; canEdit?: boolean }>()
defineEmits<{ add: [day: Day]; edit: [period: Period] }>()

const matrix = computed(() => buildMatrix(props.periods))

// Soft tints, readable in colour and in black and white.
const TINTS = [
  'bg-sky-50 border-sky-200 dark:bg-sky-950/40 dark:border-sky-800',
  'bg-amber-50 border-amber-200 dark:bg-amber-950/40 dark:border-amber-800',
  'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/40 dark:border-emerald-800',
  'bg-rose-50 border-rose-200 dark:bg-rose-950/40 dark:border-rose-800',
  'bg-violet-50 border-violet-200 dark:bg-violet-950/40 dark:border-violet-800',
  'bg-teal-50 border-teal-200 dark:bg-teal-950/40 dark:border-teal-800',
  'bg-orange-50 border-orange-200 dark:bg-orange-950/40 dark:border-orange-800',
  'bg-indigo-50 border-indigo-200 dark:bg-indigo-950/40 dark:border-indigo-800',
  'bg-lime-50 border-lime-200 dark:bg-lime-950/40 dark:border-lime-800',
  'bg-fuchsia-50 border-fuchsia-200 dark:bg-fuchsia-950/40 dark:border-fuchsia-800',
]
const subjectIds = computed(() => [...new Set(props.periods.map((period) => period.subject.id))].sort((a, b) => a - b))
const tint = (period: Period) => TINTS[subjectIds.value.indexOf(period.subject.id) % TINTS.length]

const short = (day: Day) => day.slice(0, 3)
const second = (period: Period) => (props.showClass ? [period.class?.name, period.section?.name].filter(Boolean).join(' ') : period.teacher?.name ?? 'No teacher')
</script>

<template>
  <div class="overflow-x-auto print:overflow-visible">
    <p v-if="matrix.clashes" class="mb-2 flex items-center gap-1.5 text-sm font-medium text-warning print:hidden">
      <TriangleAlert class="size-4" aria-hidden="true" />Some periods overlap on the same day. They are marked below.
    </p>
    <table class="w-full min-w-[46rem] border-separate border-spacing-1 text-left print:min-w-0 print:border-spacing-0.5" :aria-label="showClass ? 'Week by period' : 'Week by period'">
      <thead>
        <tr>
          <th scope="col" class="w-20 px-1 text-xs font-semibold text-muted-foreground print:text-black"><span class="sr-only">Day</span></th>
          <template v-for="column in matrix.columns" :key="column.number">
            <th scope="col" class="rounded-md bg-[#0B2A4A] px-2 py-1.5 text-center text-white">
              <span class="block text-xs font-semibold">{{ ordinal(column.number) }}</span>
              <span v-if="column.from" class="block text-[11px] font-normal whitespace-nowrap text-navy-100 tabular-nums print:text-white">{{ periodRange(column.from, column.to, '–') }}</span>
            </th>
            <th v-if="column.breakAfter" scope="col" class="w-8 rounded-md bg-[#E3A83B]/25 px-0.5 text-center text-[10px] font-semibold tracking-wider text-[#7a5310] uppercase dark:text-gold-200 print:text-[#7a5310]">
              <span class="[writing-mode:vertical-rl]">Break</span>
            </th>
          </template>
        </tr>
      </thead>
      <tbody>
        <tr v-for="day in matrix.days" :key="day">
          <th scope="row" class="rounded-md bg-muted px-2 py-1 align-middle text-sm font-semibold print:bg-[#e8edf3] print:text-[#0B2A4A]">
            <span class="hidden sm:inline print:inline">{{ day }}</span><span class="sm:hidden print:hidden">{{ short(day) }}</span>
            <button
              v-if="canAdd"
              type="button"
              class="mt-1 flex w-full items-center justify-center gap-0.5 rounded border border-dashed py-0.5 text-[11px] font-medium text-muted-foreground hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-ring print:hidden"
              :aria-label="`Add a period on ${day}`"
              @click="$emit('add', day)"
            >
              <Plus class="size-3" aria-hidden="true" />Add
            </button>
          </th>
          <template v-for="(cell, index) in matrix.rows[day]" :key="index">
            <td class="h-14 p-0 align-top print:h-12">
              <component
                :is="canEdit ? 'button' : 'div'"
                v-if="cell"
                :type="canEdit ? 'button' : undefined"
                :class="cn(
                  'flex size-full min-h-14 flex-col justify-center rounded-md border px-2 py-1 text-left print:min-h-12 print:rounded-sm print:px-1.5',
                  tint(cell.period),
                  cell.clash && 'border-2 border-warning',
                  canEdit && 'transition-shadow hover:ring-2 hover:ring-primary focus-visible:outline-2 focus-visible:outline-ring',
                )"
                :aria-label="canEdit ? `Change ${cell.period.subject.name} on ${day}, ${periodRange(cell.period.from_time, cell.period.to_time)}` : undefined"
                @click="canEdit && $emit('edit', cell.period)"
              >
                <span class="block truncate text-sm leading-tight font-semibold print:text-[9.5pt]">{{ cell.period.subject.name }}</span>
                <span class="block truncate text-xs leading-tight text-muted-foreground print:text-[8pt] print:text-neutral-700">{{ second(cell.period) }}</span>
                <span v-if="cell.ownTime || cell.clash" class="block text-[10px] leading-tight text-muted-foreground tabular-nums print:text-neutral-700">
                  {{ periodRange(cell.period.from_time, cell.period.to_time, '–') }}<template v-if="cell.clash"> · overlaps</template>
                </span>
              </component>
              <div v-else class="size-full min-h-14 rounded-md border border-dashed border-border/70 print:min-h-12 print:border-neutral-300" aria-hidden="true" />
            </td>
            <td v-if="matrix.columns[index]?.breakAfter" class="rounded-md bg-[#E3A83B]/10 print:bg-[#fbf3e2]" aria-hidden="true" />
          </template>
        </tr>
      </tbody>
    </table>
    <p v-if="!matrix.columns.length" class="px-1 py-3 text-sm text-muted-foreground">No periods yet.</p>
  </div>
</template>
