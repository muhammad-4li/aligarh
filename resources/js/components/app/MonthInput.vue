<script setup lang="ts">
import { CalendarRange, ChevronLeft, ChevronRight } from '@lucide/vue'
import { computed, ref, watch, type HTMLAttributes } from 'vue'
import Popover from '@/components/ui/Popover.vue'
import { buttonVariants, fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { dayjs } from '@/lib/dates'

/** A month as YYYY-MM: the twelve months of a year on one panel, with arrows for other years. */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ min?: string; max?: string; disabled?: boolean; placeholder?: string; /** Adds "Any month", for filters. */ clearable?: boolean; class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()

const open = ref(false)
const year = ref(dayjs().year())
watch(open, (isOpen) => {
  if (isOpen) year.value = Number((model.value ?? props.max ?? dayjs().format('YYYY-MM')).slice(0, 4))
})

const months = computed(() =>
  Array.from({ length: 12 }, (_, index) => {
    const value = `${year.value}-${String(index + 1).padStart(2, '0')}`
    return {
      value,
      short: dayjs(`${value}-01`).format('MMM'),
      long: dayjs(`${value}-01`).format('MMMM YYYY'),
      disabled: (!!props.min && value < props.min) || (!!props.max && value > props.max),
      current: value === dayjs().format('YYYY-MM'),
    }
  }),
)
const canGoBack = computed(() => !props.min || Number(props.min.slice(0, 4)) < year.value)
const canGoOn = computed(() => !props.max || Number(props.max.slice(0, 4)) > year.value)
const text = computed(() => (model.value && /^\d{4}-\d{2}$/.test(model.value) ? dayjs(`${model.value}-01`).format('MMMM YYYY') : ''))

function pick(value: string | null): void {
  model.value = value
  open.value = false
}
const arrowClass = buttonVariants({ variant: 'ghost', size: 'icon-sm' })
</script>

<template>
  <Popover v-model:open="open" label="Choose a month">
    <template #trigger>
      <button
        v-bind="$attrs"
        type="button"
        :disabled="disabled"
        :data-value="model ?? ''"
        :class="cn(fieldClass, 'items-center gap-2 text-left', !text && 'text-muted-foreground', props.class)"
      >
        <CalendarRange class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <span class="truncate">{{ text || placeholder || 'Choose a month' }}</span>
      </button>
    </template>
    <div class="w-64 p-3">
      <div class="mb-2 flex items-center justify-between">
        <button type="button" :class="arrowClass" :disabled="!canGoBack" aria-label="Previous year" @click="year--"><ChevronLeft aria-hidden="true" /></button>
        <p class="text-sm font-semibold tabular-nums" aria-live="polite">{{ year }}</p>
        <button type="button" :class="arrowClass" :disabled="!canGoOn" aria-label="Next year" @click="year++"><ChevronRight aria-hidden="true" /></button>
      </div>
      <div class="grid grid-cols-3 gap-1.5">
        <button
          v-for="month in months"
          :key="month.value"
          type="button"
          :disabled="month.disabled"
          :aria-label="month.long"
          :aria-pressed="month.value === model"
          :class="cn(
            'h-9 rounded-md text-sm font-medium hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-40',
            month.current && 'text-primary',
            month.value === model && 'bg-primary text-primary-foreground hover:bg-primary-hover',
          )"
          @click="pick(month.value)"
        >
          {{ month.short }}
        </button>
      </div>
      <button v-if="clearable && model" type="button" :class="buttonVariants({ variant: 'ghost', size: 'sm', class: 'mt-2 w-full' })" @click="pick(null)">Any month</button>
    </div>
  </Popover>
</template>
