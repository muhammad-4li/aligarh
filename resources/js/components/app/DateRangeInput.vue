<script lang="ts">
/** Two days as YYYY-MM-DD, both included. Both empty means "all dates". */
export interface DateRangeValue {
  from?: string | null
  to?: string | null
}
</script>

<script setup lang="ts">
import { CalendarDays, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, X } from '@lucide/vue'
import { useMediaQuery } from '@vueuse/core'
import {
  RangeCalendarCell, RangeCalendarCellTrigger, RangeCalendarGrid, RangeCalendarGridBody, RangeCalendarGridHead,
  RangeCalendarGridRow, RangeCalendarHeadCell, RangeCalendarNext, RangeCalendarPrev, RangeCalendarRoot,
  type DateRange, type DateValue,
} from 'reka-ui'
import { computed, ref, shallowRef, watch, type HTMLAttributes } from 'vue'
import Popover from '@/components/ui/Popover.vue'
import { buttonVariants, fieldClass } from '@/components/ui/variants'
import { toCalendarDate } from '@/lib/calendar'
import { cn } from '@/lib/cn'
import { dayjs, formatDate, toApiDate } from '@/lib/dates'

/**
 * A period: common ones in one click ("This month"), or first and last day on the calendar.
 * A change is sent only when both days are chosen, so lists never load half a range.
 */
const props = withDefaults(
  defineProps<{
    /** What the period is for; read out by screen readers. */
    label: string
    id?: string
    /** Off where a period is required: no "All dates" and no clear button. */
    clearable?: boolean
    class?: HTMLAttributes['class']
  }>(),
  { clearable: true },
)
const model = defineModel<DateRangeValue>({ default: () => ({}) })

const open = ref(false)
const draft = shallowRef<DateRange>({ start: undefined, end: undefined })
const today = ref(dayjs())
const isWide = useMediaQuery('(min-width: 720px)')

watch(open, (isOpen) => {
  if (!isOpen) return
  // Start from what is applied, dropping a half-made choice; a tab left open overnight gets the new day.
  today.value = dayjs()
  draft.value = { start: toCalendarDate(model.value.from), end: toCalendarDate(model.value.to) }
})

function apply(from: string | null, to: string | null): void {
  model.value = { from, to }
  open.value = false
}
function onPick(range: DateRange): void {
  draft.value = range
  if (range.start && range.end) apply(range.start.toString(), range.end.toString())
}

interface Preset {
  label: string
  from: string | null
  to: string | null
}
const presets = computed<Preset[]>(() => {
  const now = today.value
  const preset = (label: string, from: typeof now, to = now): Preset => ({ label, from: toApiDate(from), to: toApiDate(to) })
  const lastMonth = now.subtract(1, 'month')
  const lastYear = now.subtract(1, 'year')
  return [
    preset('Today', now),
    preset('Yesterday', now.subtract(1, 'day'), now.subtract(1, 'day')),
    // Weeks start on Monday, as on the calendar.
    preset('This week', now.subtract((now.day() + 6) % 7, 'day')),
    preset('Last 7 days', now.subtract(6, 'day')),
    preset('This month', now.startOf('month')),
    preset('Last month', lastMonth.startOf('month'), lastMonth.endOf('month')),
    preset('Last 30 days', now.subtract(29, 'day')),
    preset('This year', now.startOf('year')),
    preset('Last year', lastYear.startOf('year'), lastYear.endOf('year')),
    ...(props.clearable ? [{ label: 'All dates', from: null, to: null }] : []),
  ]
})
const activePreset = computed(() => presets.value.find((item) => item.from === (model.value.from || null) && item.to === (model.value.to || null)))

const isEmpty = computed(() => !model.value.from && !model.value.to)
const days = computed(() => {
  const { from, to } = model.value
  if (from && to) return from === to ? formatDate(from) : `${formatDate(from)} – ${formatDate(to)}`
  if (from) return `From ${formatDate(from)}`
  return to ? `Until ${formatDate(to)}` : ''
})
const text = computed(() => activePreset.value?.label ?? (days.value || 'Choose dates'))
const hint = computed(() =>
  draft.value.start && !draft.value.end ? `From ${formatDate(draft.value.start.toString())}. Now choose the last day.` : 'Choose the first day, then the last.',
)

const lastYearPage = (date: DateValue) => date.subtract({ years: 1 })
const nextYearPage = (date: DateValue) => date.add({ years: 1 })
const arrowClass = buttonVariants({ variant: 'ghost', size: 'icon-sm' })
</script>

<template>
  <div :class="cn('relative w-full', props.class)">
    <Popover v-model:open="open" :label="label">
      <template #trigger>
        <button
          :id="id"
          type="button"
          :aria-label="`${label}: ${text}`"
          :title="days || undefined"
          :class="cn(fieldClass, 'items-center gap-2 text-left', clearable && !isEmpty && 'pr-9')"
        >
          <CalendarDays class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          <span class="truncate">{{ text }}</span>
        </button>
      </template>

      <div class="flex flex-col sm:flex-row">
        <div class="flex shrink-0 flex-wrap gap-1 border-b p-2 sm:w-36 sm:flex-col sm:flex-nowrap sm:border-r sm:border-b-0">
          <button
            v-for="preset in presets"
            :key="preset.label"
            type="button"
            :aria-pressed="preset === activePreset"
            :class="cn('rounded-md px-2.5 py-1 text-left text-sm hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring', preset === activePreset && 'bg-primary/10 font-medium text-primary')"
            @click="apply(preset.from, preset.to)"
          >
            {{ preset.label }}
          </button>
        </div>

        <RangeCalendarRoot
          v-slot="{ grid, weekDays }"
          :model-value="draft"
          :calendar-label="label"
          :number-of-months="isWide ? 2 : 1"
          :week-starts-on="1"
          fixed-weeks
          class="p-3"
          @update:model-value="onPick"
        >
          <div class="mb-2 flex items-center justify-between">
            <div class="flex">
              <RangeCalendarPrev :prev-page="lastYearPage" :class="arrowClass" aria-label="Previous year"><ChevronsLeft aria-hidden="true" /></RangeCalendarPrev>
              <RangeCalendarPrev :class="arrowClass" aria-label="Previous month"><ChevronLeft aria-hidden="true" /></RangeCalendarPrev>
            </div>
            <div class="flex">
              <RangeCalendarNext :class="arrowClass" aria-label="Next month"><ChevronRight aria-hidden="true" /></RangeCalendarNext>
              <RangeCalendarNext :next-page="nextYearPage" :class="arrowClass" aria-label="Next year"><ChevronsRight aria-hidden="true" /></RangeCalendarNext>
            </div>
          </div>

          <div class="flex justify-center gap-5">
            <div v-for="month in grid" :key="month.value.toString()">
              <p class="mb-2 text-center text-sm font-medium">{{ formatDate(month.value.toString(), 'MMMM YYYY') }}</p>
              <RangeCalendarGrid class="border-collapse">
                <RangeCalendarGridHead>
                  <RangeCalendarGridRow class="flex">
                    <RangeCalendarHeadCell v-for="day in weekDays" :key="day" class="w-8 text-xs font-normal text-muted-foreground">{{ day }}</RangeCalendarHeadCell>
                  </RangeCalendarGridRow>
                </RangeCalendarGridHead>
                <RangeCalendarGridBody>
                  <RangeCalendarGridRow v-for="(week, index) in month.rows" :key="index" class="mt-0.5 flex">
                    <RangeCalendarCell
                      v-for="date in week"
                      :key="date.toString()"
                      :date="date"
                      class="p-0 text-center first:rounded-l-md last:rounded-r-md has-[[data-highlighted]:not([data-outside-view])]:bg-primary/10 has-[[data-selected]:not([data-outside-view])]:bg-primary/10 has-[[data-selection-end]]:rounded-r-md has-[[data-selection-start]]:rounded-l-md"
                    >
                      <!-- Days of the neighbouring month are greyed and not clickable: the same day shows in its own month. -->
                      <RangeCalendarCellTrigger
                        :day="date"
                        :month="month.value"
                        :class="cn(
                          'inline-flex size-8 cursor-pointer items-center justify-center rounded-md text-sm tabular-nums hover:bg-primary/15 focus-visible:outline-2 focus-visible:outline-ring',
                          'data-[today]:font-semibold [&[data-today]:not([data-selection-start],[data-selection-end])]:text-primary',
                          'data-[selection-start]:bg-primary data-[selection-start]:text-primary-foreground data-[selection-end]:bg-primary data-[selection-end]:text-primary-foreground',
                          'data-[outside-view]:pointer-events-none data-[outside-view]:bg-transparent data-[outside-view]:font-normal data-[outside-view]:text-muted-foreground/50',
                        )"
                      />
                    </RangeCalendarCell>
                  </RangeCalendarGridRow>
                </RangeCalendarGridBody>
              </RangeCalendarGrid>
            </div>
          </div>
          <p class="mt-3 border-t pt-2 text-xs text-muted-foreground" aria-live="polite">{{ hint }}</p>
        </RangeCalendarRoot>
      </div>
    </Popover>

    <button
      v-if="clearable && !isEmpty"
      type="button"
      :aria-label="`Clear ${label.toLowerCase()}`"
      class="absolute inset-y-0 right-2 my-auto inline-flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
      @click="apply(null, null)"
    >
      <X class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
