<script setup lang="ts">
import { CalendarDays } from '@lucide/vue'
import { computed, ref, useId, watch, type HTMLAttributes } from 'vue'
import Calendar from '@/components/ui/Calendar.vue'
import Popover from '@/components/ui/Popover.vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { displayFormats, entryFormat, formatDate, parseTypedDate } from '@/lib/dates'

/**
 * A date as YYYY-MM-DD (the API format), shown in the school's format (System settings > Display).
 * Type it (in figures, e.g. 09/03/2015, or as shown, e.g. 9 Mar 2015) or pick it from the calendar.
 */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ min?: string; max?: string; disabled?: boolean; placeholder?: string; class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()

const open = ref(false)
const editing = ref(false)
const text = ref('')
const problem = ref('')
const problemId = `date-problem-${useId()}`

const entry = computed(() => entryFormat(displayFormats.date))
const shown = (value: string | null | undefined, format?: string) => (value ? formatDate(value, format) : '')

// Outside typing the field shows the date as the school writes it; while typing, in figures.
watch(
  () => [model.value, displayFormats.date] as const,
  () => {
    if (!editing.value) text.value = shown(model.value)
  },
  { immediate: true },
)

function check(value: string | null): string {
  if (!value) return ''
  if (props.min && value < props.min) return `Choose ${shown(props.min)} or later.`
  if (props.max && value > props.max) return `Choose ${shown(props.max)} or earlier.`
  return ''
}

/** Takes the typed text once it is a whole date (or empty); a half-typed date waits for more. */
function onInput(event: Event): void {
  text.value = (event.target as HTMLInputElement).value
  problem.value = ''
  if (!text.value.trim()) {
    if (model.value !== null) model.value = null
    return
  }
  const value = parseTypedDate(text.value)
  if (value && value !== model.value) model.value = value
}

function onFocus(): void {
  editing.value = true
  if (model.value && parseTypedDate(text.value) === model.value) text.value = shown(model.value, entry.value)
}

function onBlur(): void {
  editing.value = false
  if (!text.value.trim()) {
    problem.value = ''
    return
  }
  const value = parseTypedDate(text.value)
  if (!value) {
    problem.value = `Type the date as ${entry.value}, e.g. ${shown('2015-03-09', entry.value)}.`
    if (model.value !== null) model.value = null
    return
  }
  problem.value = check(value)
  if (value !== model.value) model.value = value
  text.value = shown(value)
}

const picked = computed({
  get: () => model.value,
  set: (value) => {
    model.value = value
    problem.value = ''
    text.value = shown(value)
    open.value = false
  },
})
</script>

<template>
  <div :class="cn('relative w-full', props.class)">
    <input
      v-bind="$attrs"
      type="text"
      data-date-input
      autocomplete="off"
      :disabled="disabled"
      :value="text"
      :placeholder="placeholder ?? entry"
      :aria-invalid="problem ? true : ($attrs['aria-invalid'] as boolean | undefined)"
      :aria-errormessage="problem ? problemId : undefined"
      :class="cn(fieldClass, 'pr-10 tabular-nums')"
      @input="onInput"
      @focus="onFocus"
      @blur="onBlur"
      @keydown.enter="onBlur"
    />
    <Popover v-model:open="open" align="end" label="Choose a date">
      <template #trigger>
        <button
          type="button"
          :disabled="disabled"
          aria-label="Open calendar"
          class="absolute top-0 right-1.5 my-1.5 inline-flex size-7 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50"
        >
          <CalendarDays class="size-4" aria-hidden="true" />
        </button>
      </template>
      <Calendar v-model="picked" label="Choose a date" :min="min" :max="max" />
    </Popover>
    <p v-if="problem" :id="problemId" class="mt-1 text-xs font-medium text-danger">{{ problem }}</p>
  </div>
</template>
