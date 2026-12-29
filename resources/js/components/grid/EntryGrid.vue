<script setup lang="ts">
import { Save, Undo2 } from '@lucide/vue'
import { computed, nextTick, ref } from 'vue'
import { toast } from 'vue-sonner'
import Alert from '@/components/ui/Alert.vue'
import Button from '@/components/ui/Button.vue'
import { cn } from '@/lib/cn'
import EntryGridCell from './EntryGridCell.vue'
import type { GridColumn, GridRow } from './types'
import type { EntryGridState } from './useEntryGrid'

/**
 * A table to type many entries in, like a spreadsheet: Enter and the arrow keys move between cells, and
 * cells copied from Excel can be pasted from any cell on. The names stay in view while scrolling. State
 * and saving are in useEntryGrid(); `columns` and `rows` may be a part of the grid's (a section, a subject).
 */
const props = defineProps<{
  grid: EntryGridState
  caption: string
  rowLabel: string
  columns?: GridColumn[]
  rows?: GridRow[]
  /** A last column worked out from the row, e.g. the total. */
  result?: { label: string; value: (row: GridRow) => string }
  saveLabel?: string
  /** Said instead of how many entries are not saved, e.g. the total of the payments. */
  summary?: string
}>()
const emit = defineEmits<{ saved: [] }>()

const columns = computed(() => props.columns ?? props.grid.columns.value)
const rows = computed(() => props.rows ?? props.grid.rows.value)
const groups = computed(() => {
  const list: Array<{ label: string; span: number }> = []
  for (const column of columns.value) {
    const last = list.at(-1)
    if (last && column.group && last.label === column.group) last.span++
    else list.push({ label: column.group ?? '', span: 1 })
  }
  return list
})
const hasGroups = computed(() => columns.value.some((column) => column.group))
const table = ref<HTMLElement | null>(null)

function position(target: EventTarget | null): { row: number; column: string } | null {
  const cell = (target as HTMLElement | null)?.dataset?.cell
  if (!cell) return null
  const at = cell.indexOf('|')
  return { row: Number(cell.slice(0, at)), column: cell.slice(at + 1) }
}
function focusCell(row: number | undefined, column: string | undefined): boolean {
  if (row === undefined || column === undefined) return false
  const cell = [...(table.value?.querySelectorAll<HTMLElement>('[data-cell]') ?? [])].find((item) => item.dataset.cell === `${row}|${column}`)
  cell?.focus()
  cell?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
  return !!cell
}

function onKeydown(event: KeyboardEvent): void {
  const at = position(event.target)
  if (!at || event.altKey || event.ctrlKey || event.metaKey || event.isComposing) return
  const isList = event.target instanceof HTMLSelectElement
  const editable = columns.value.filter((column) => !column.readonly)
  const [y, x] = [rows.value.findIndex((row) => row.id === at.row), editable.findIndex((column) => column.key === at.column)]
  let [down, across] = [0, 0]
  if (event.key === 'Enter') down = event.shiftKey ? -1 : 1
  else if (isList) return
  else if (event.key === 'ArrowDown') down = 1
  else if (event.key === 'ArrowUp') down = -1
  else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
    // Inside a word the arrows move the cursor, as usual; at its end (or with all of it selected) they change cell.
    const input = event.target as HTMLInputElement
    const [from, to] = [input.selectionStart ?? 0, input.selectionEnd ?? 0]
    const all = from === 0 && to === input.value.length
    if (event.shiftKey || (!all && (from !== to || (event.key === 'ArrowLeft' ? from > 0 : to < input.value.length)))) return
    across = event.key === 'ArrowLeft' ? -1 : 1
  } else return
  event.preventDefault()
  focusCell(rows.value[y + down]?.id, editable[x + across]?.key)
}

function onPaste(event: ClipboardEvent): void {
  const at = position(event.target)
  const text = event.clipboardData?.getData('text/plain') ?? ''
  // One plain value is pasted into the cell as usual.
  if (!at || !/[\t\n\r]/.test(text.replace(/[\r\n]+$/, ''))) return
  event.preventDefault()
  // Leave the cell first, or what was being typed in it would be written over the pasted text.
  ;(event.target as HTMLElement).blur()
  const { filled, left } = props.grid.paste(text, at, rows.value.map((row) => row.id), columns.value)
  void nextTick(() => focusCell(at.row, at.column))
  if (left) toast.warning(`${left} pasted ${left === 1 ? 'cell' : 'cells'} did not fit: the grid ends before them.`)
  else toast.success(`${filled} cells pasted. Check them, then save.`)
}

function showProblem(): void {
  const first = props.grid.problems.value.find((problem) => rows.value.some((row) => row.id === problem.row) && columns.value.some((column) => column.key === problem.column))
  if (first) focusCell(first.row, first.column)
  else toast.warning('The entries to correct are in a part of the list that is not shown. Show the whole list to see them.')
}
async function save(): Promise<void> {
  // What is being typed now counts too.
  if (document.activeElement instanceof HTMLElement && table.value?.contains(document.activeElement)) document.activeElement.blur()
  await nextTick()
  if (props.grid.problems.value.length && !props.grid.recheck) return showProblem()
  if (await props.grid.save()) emit('saved')
  else showFirstRefused()
}
function showFirstRefused(): void {
  void nextTick(() => props.grid.problems.value.length && showProblem())
}
const status = computed(() => {
  const { problems, changes, conflicts } = props.grid
  if (problems.value.length) return `${problems.value.length} ${problems.value.length === 1 ? 'entry needs' : 'entries need'} correcting`
  if (conflicts.size) return `${conflicts.size} ${conflicts.size === 1 ? 'entry was' : 'entries were'} changed by someone else. Check, then save again.`
  if (props.summary) return props.summary
  if (changes.value.length) return `${changes.value.length} ${changes.value.length === 1 ? 'entry' : 'entries'} not saved yet`
  return 'Everything is saved'
})
</script>

<template>
  <div class="grid min-w-0 gap-3">
    <Alert v-if="grid.restored.value" tone="info" title="Your entries from before are back">
      {{ grid.restored.value }} {{ grid.restored.value === 1 ? 'entry' : 'entries' }} you did not save {{ grid.restored.value === 1 ? 'is' : 'are' }} in the grid again.
      <Button variant="link" @click="grid.discard()">Throw them away</Button>
    </Alert>

    <div ref="table" class="max-h-[70vh] min-w-0 overflow-auto rounded-lg border bg-card shadow-xs" @keydown="onKeydown" @paste="onPaste">
      <table class="w-full border-separate border-spacing-0 text-sm">
        <caption class="sr-only">{{ caption }}</caption>
        <thead class="sticky top-0 z-20 bg-muted text-xs">
          <tr v-if="hasGroups">
            <th rowspan="2" scope="col" class="sticky left-0 z-10 min-w-36 border-r border-b bg-muted px-3 py-2 text-left align-bottom font-semibold sm:min-w-52">{{ rowLabel }}</th>
            <th v-for="(group, index) in groups" :key="index" :colspan="group.span" scope="colgroup" class="border-r border-b px-2 py-1.5 text-center font-semibold">{{ group.label }}</th>
            <th v-if="result" rowspan="2" scope="col" class="border-b px-3 py-2 text-right align-bottom font-semibold">{{ result.label }}</th>
          </tr>
          <tr>
            <th v-if="!hasGroups" scope="col" class="sticky left-0 z-10 min-w-36 border-r border-b bg-muted px-3 py-2 text-left font-semibold sm:min-w-52">{{ rowLabel }}</th>
            <th v-for="column in columns" :key="column.key" scope="col" :class="cn('border-r border-b px-2 py-1.5 font-medium', column.align === 'right' ? 'text-right' : 'text-left')">
              <div :class="cn(column.width ?? 'w-24', column.align === 'right' && 'ml-auto')">
                {{ column.label }}
                <span v-if="column.hint" class="block font-normal text-muted-foreground">{{ column.hint }}</span>
              </div>
            </th>
            <th v-if="result && !hasGroups" scope="col" class="border-b px-3 py-2 text-right font-semibold">{{ result.label }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <th scope="row" class="sticky left-0 z-10 max-w-36 border-r border-b bg-card px-3 py-1.5 text-left font-normal sm:max-w-72">
              <span class="block truncate font-medium">{{ row.name }}</span>
              <span v-if="row.detail" class="block truncate text-xs text-muted-foreground">{{ row.detail }}</span>
            </th>
            <EntryGridCell v-for="column in columns" :key="column.key" :grid="grid" :column="column" :row="row.id" :row-name="row.name" />
            <td v-if="result" class="border-b px-3 py-2.5 text-right font-medium whitespace-nowrap tabular-nums">{{ result.value(row) }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8">
      <div class="flex flex-wrap items-center justify-end gap-2 px-4 py-3 lg:px-8">
        <p class="mr-auto text-sm text-muted-foreground" role="status">
          {{ status }}
          <Button v-if="grid.problems.value.length" variant="link" @click="showProblem">Show</Button>
        </p>
        <Button v-if="grid.beforePaste.value" variant="outline" @click="grid.undoPaste()"><Undo2 aria-hidden="true" />Undo paste</Button>
        <slot name="actions" />
        <Button :disabled="!grid.dirty.value" :loading="grid.saving.value" @click="save"><Save v-if="!grid.saving.value" aria-hidden="true" />{{ saveLabel ?? 'Save' }}</Button>
      </div>
    </div>
  </div>
</template>
