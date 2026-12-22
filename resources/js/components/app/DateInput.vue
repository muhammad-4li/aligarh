<script setup lang="ts">
import { CalendarDays } from '@lucide/vue'
import { computed, ref, type HTMLAttributes } from 'vue'
import Calendar from '@/components/ui/Calendar.vue'
import Popover from '@/components/ui/Popover.vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

/**
 * A date as YYYY-MM-DD (the API format). Type it, or pick it from the calendar. The field itself is
 * the browser's own, so typing, screen readers and phones work as people expect.
 */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ min?: string; max?: string; disabled?: boolean; class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()

const open = ref(false)
const picked = computed({
  get: () => model.value,
  set: (value) => {
    model.value = value
    open.value = false
  },
})
</script>

<template>
  <div :class="cn('relative w-full', props.class)">
    <input
      v-bind="$attrs"
      type="date"
      :min="min"
      :max="max"
      :disabled="disabled"
      :value="model ?? ''"
      :class="cn(fieldClass, 'pr-10 tabular-nums [&::-webkit-calendar-picker-indicator]:hidden')"
      @input="model = ($event.target as HTMLInputElement).value || null"
    />
    <Popover v-model:open="open" align="end" label="Choose a date">
      <template #trigger>
        <button
          type="button"
          :disabled="disabled"
          aria-label="Open calendar"
          class="absolute inset-y-0 right-1.5 my-auto inline-flex size-7 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50"
        >
          <CalendarDays class="size-4" aria-hidden="true" />
        </button>
      </template>
      <Calendar v-model="picked" label="Choose a date" :min="min" :max="max" />
    </Popover>
  </div>
</template>
