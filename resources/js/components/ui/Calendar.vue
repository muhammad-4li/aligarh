<script setup lang="ts">
import { getLocalTimeZone, today, type DateValue } from '@internationalized/date'
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import {
  CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow,
  CalendarHeadCell, CalendarHeader, CalendarNext, CalendarPrev, CalendarRoot,
} from 'reka-ui'
import { computed, shallowRef } from 'vue'
import { toCalendarDate } from '@/lib/calendar'
import { cn } from '@/lib/cn'
import { dayjs } from '@/lib/dates'
import { buttonVariants } from './variants'

/** One month with month and year lists, so a date of birth is a few clicks away. Dates are YYYY-MM-DD. */
const props = defineProps<{ label: string; min?: string; max?: string }>()
const model = defineModel<string | null>()

const selected = computed(() => toCalendarDate(model.value))
const minValue = computed(() => toCalendarDate(props.min))
const maxValue = computed(() => toCalendarDate(props.max))

const now = today(getLocalTimeZone())
function firstShown(): DateValue {
  if (selected.value) return selected.value
  if (maxValue.value && now.compare(maxValue.value) > 0) return maxValue.value
  if (minValue.value && now.compare(minValue.value) < 0) return minValue.value
  return now
}
/** The month on screen. */
const shown = shallowRef<DateValue>(firstShown())

const months = Array.from({ length: 12 }, (_, index) => ({ value: index + 1, label: dayjs(new Date(2000, index, 1)).format('MMMM') }))
const years = computed(() => {
  const first = Math.min(minValue.value?.year ?? now.year - 100, shown.value.year)
  const last = Math.max(maxValue.value?.year ?? now.year + 10, shown.value.year)
  return Array.from({ length: last - first + 1 }, (_, index) => first + index)
})
const show = (part: { month?: number; year?: number }) => (shown.value = shown.value.set(part))
const chosen = (event: Event) => Number((event.target as HTMLSelectElement).value)

function pick(value: DateValue | DateValue[] | undefined): void {
  if (value && !Array.isArray(value)) model.value = value.toString()
}

const listClass = 'h-8 rounded-md border border-input bg-card px-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-ring'
const arrowClass = buttonVariants({ variant: 'ghost', size: 'icon-sm' })
</script>

<template>
  <CalendarRoot
    v-slot="{ grid, weekDays }"
    :model-value="selected"
    :placeholder="shown"
    :min-value="minValue"
    :max-value="maxValue"
    :calendar-label="label"
    :week-starts-on="1"
    fixed-weeks
    prevent-deselect
    class="p-3"
    @update:model-value="pick"
    @update:placeholder="(value) => (shown = value)"
  >
    <CalendarHeader class="mb-2 flex items-center justify-between gap-1">
      <CalendarPrev :class="arrowClass" aria-label="Previous month"><ChevronLeft aria-hidden="true" /></CalendarPrev>
      <div class="flex gap-1">
        <select :value="shown.month" aria-label="Month" :class="listClass" @change="(event) => show({ month: chosen(event) })">
          <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
        </select>
        <select :value="shown.year" aria-label="Year" :class="listClass" @change="(event) => show({ year: chosen(event) })">
          <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
        </select>
      </div>
      <CalendarNext :class="arrowClass" aria-label="Next month"><ChevronRight aria-hidden="true" /></CalendarNext>
    </CalendarHeader>

    <CalendarGrid v-for="month in grid" :key="month.value.toString()" class="w-full border-collapse">
      <CalendarGridHead>
        <CalendarGridRow class="flex justify-between">
          <CalendarHeadCell v-for="day in weekDays" :key="day" class="w-9 text-xs font-normal text-muted-foreground">{{ day }}</CalendarHeadCell>
        </CalendarGridRow>
      </CalendarGridHead>
      <CalendarGridBody>
        <CalendarGridRow v-for="(week, index) in month.rows" :key="index" class="mt-1 flex justify-between">
          <CalendarCell v-for="date in week" :key="date.toString()" :date="date" class="p-0 text-center">
            <CalendarCellTrigger
              :day="date"
              :month="month.value"
              :class="cn(
                'inline-flex size-9 cursor-pointer items-center justify-center rounded-md text-sm tabular-nums hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring',
                'data-[today]:font-semibold [&[data-today]:not([data-selected])]:text-primary data-[outside-view]:text-muted-foreground/60',
                'data-[selected]:bg-primary data-[selected]:text-primary-foreground data-[selected]:hover:bg-primary-hover',
                'data-[disabled]:pointer-events-none data-[disabled]:opacity-40',
              )"
            />
          </CalendarCell>
        </CalendarGridRow>
      </CalendarGridBody>
    </CalendarGrid>
  </CalendarRoot>
</template>
