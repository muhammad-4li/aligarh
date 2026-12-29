<script setup lang="ts">
import { computed, ref } from 'vue'
import { cn } from '@/lib/cn'
import type { GridColumn } from './types'
import type { EntryGridState } from './useEntryGrid'

/** One cell. It redraws only when its own text or problem changes, so a class with many subjects stays quick. */
const props = defineProps<{ grid: EntryGridState; column: GridColumn; row: number; rowName: string }>()

const text = computed(() => props.grid.value(props.row, props.column.key))
/** While typing, the text exactly as typed; tidied once the cell is left. */
const typing = ref<string | null>(null)
const shown = computed(() => typing.value ?? props.column.compute?.(props.row, props.grid.others(props.row)) ?? props.column.show?.(text.value) ?? text.value)
const conflict = computed(() => props.grid.conflicts.get(`${props.row}|${props.column.key}`))
const changed = computed(() => props.grid.isChanged(props.row, props.column.key))
// A half-typed entry is not a mistake yet.
const problem = computed(() => (typing.value !== null ? null : props.grid.problem(props.row, props.column)))
// Old saved entries that would not pass today are left alone until their row is changed.
const rowTouched = computed(() => props.grid.columns.value.some((column) => props.grid.isChanged(props.row, column.key)))
const visibleProblem = computed(() => (rowTouched.value || props.grid.refused.has(`${props.row}|${props.column.key}`) ? problem.value : null))
const note = computed(() => visibleProblem.value ?? (conflict.value !== undefined ? `Someone else changed this to ${conflict.value === '' ? 'empty' : (props.column.show?.(conflict.value) ?? conflict.value)}. Save again to use yours.` : null))
const noteId = computed(() => `note-${props.row}-${props.column.key}`)

function onInput(event: Event): void {
  typing.value = (event.target as HTMLInputElement).value
  props.grid.set(props.row, props.column, typing.value, false)
}
function leave(): void {
  if (typing.value === null) return
  const typed = typing.value
  typing.value = null
  props.grid.set(props.row, props.column, typed)
}
/** Escape puts back what is saved. */
function restore(): void {
  typing.value = null
  props.grid.set(props.row, props.column, props.grid.savedText(props.row, props.column.key))
}

const boxClass = computed(() => cn(
  'h-9 w-full min-w-0 rounded border border-transparent bg-transparent px-2 text-sm outline-none hover:border-input focus:border-ring focus:bg-card focus:ring-1 focus:ring-ring',
  'placeholder:text-muted-foreground/70',
  props.column.align === 'right' && 'text-right tabular-nums',
  changed.value && 'bg-primary/10 font-medium',
  conflict.value !== undefined && 'border-warning bg-warning-soft',
  visibleProblem.value && 'border-danger bg-danger-soft hover:border-danger',
))
</script>

<template>
  <td :class="cn('border-r border-b p-0.5 align-top last:border-r-0', column.readonly && 'px-2.5 py-2 text-muted-foreground', column.readonly && column.align === 'right' && 'text-right tabular-nums')">
    <template v-if="column.readonly">{{ shown || '–' }}</template>
    <select
      v-else-if="column.options"
      :value="text"
      :class="boxClass"
      :data-cell="`${row}|${column.key}`"
      :aria-label="`${rowName}, ${column.group ? `${column.group} ` : ''}${column.label}`"
      :aria-invalid="!!visibleProblem || undefined"
      :aria-describedby="note ? noteId : undefined"
      @change="(event) => grid.set(row, column, (event.target as HTMLSelectElement).value)"
    >
      <option value="">{{ column.placeholder ?? '' }}</option>
      <option v-for="option in column.options" :key="option.value" :value="option.value">{{ option.label }}</option>
      <!-- A saved value that is not one of the choices any more. -->
      <option v-if="text && !column.options.some((option) => option.value === text)" :value="text">{{ text }}</option>
    </select>
    <input
      v-else
      :value="shown"
      :class="boxClass"
      :inputmode="column.inputmode"
      :maxlength="column.maxlength"
      :placeholder="column.placeholder"
      autocomplete="off"
      spellcheck="false"
      :data-cell="`${row}|${column.key}`"
      :aria-label="`${rowName}, ${column.group ? `${column.group} ` : ''}${column.label}`"
      :aria-invalid="!!visibleProblem || undefined"
      :aria-describedby="note ? noteId : undefined"
      @focus="(event) => (event.target as HTMLInputElement).select()"
      @input="onInput"
      @blur="leave"
      @keydown.escape.prevent="restore"
    />
    <p v-if="note" :id="noteId" :class="cn('px-1 pb-0.5 text-xs leading-tight', visibleProblem ? 'text-danger' : 'text-warning')">{{ note }}</p>
  </td>
</template>
