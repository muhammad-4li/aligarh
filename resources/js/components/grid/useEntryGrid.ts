import { useDebounceFn } from '@vueuse/core'
import { computed, onScopeDispose, reactive, ref, shallowRef, type Ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { toast } from 'vue-sonner'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import type { GridChange, GridColumn, GridRow } from './types'

const KEEP_DRAFT_DAYS = 7

export interface EntryGridOptions {
  columns: Ref<GridColumn[]>
  /** Sends the changed cells and gives the rows as they now stand. Must refuse with 409 when a cell changed meanwhile. */
  save: (changes: GridChange[]) => Promise<GridRow[]>
  /** Gives the rows as they now stand, after a 409. */
  reload: () => Promise<GridRow[]>
  /** Asked just before saving, e.g. to confirm a total; false stops the save. */
  before?: () => Promise<boolean>
  /** The server checks the rows each time and says what is wrong (see mark()), so mistakes do not stop a save. */
  recheck?: boolean
}

export const cellKey = (row: number, column: string): string => `${row}|${column}`

/**
 * State of an entry grid: only cells that differ from what is saved are kept, checked and sent. They are
 * also kept in this browser until saved, so a closed tab or a lost connection loses nothing.
 */
export function useEntryGrid(options: EntryGridOptions) {
  const confirm = useConfirm()
  const rows = shallowRef<GridRow[]>([])
  const byId = computed(() => new Map(rows.value.map((row) => [row.id, row])))
  /** The changed cells: the saved text each was changed from, and the new text. */
  const typed = reactive(new Map<string, GridChange>())
  /** What the server said about a cell; gone once the cell is changed. */
  const refused = reactive(new Map<string, string>())
  /** Cells someone else changed while they were being changed here: what they hold now. */
  const conflicts = reactive(new Map<string, string>())
  const saving = ref(false)
  const restored = ref(0)
  /** How things were before the last paste, for "Undo paste". */
  const beforePaste = shallowRef<Array<[number, string, string]> | null>(null)
  let draftKey: string | null = null

  const savedText = (row: number, column: string): string => byId.value.get(row)?.cells[column] ?? ''
  const value = (row: number, column: string): string => typed.get(cellKey(row, column))?.to ?? savedText(row, column)
  const isChanged = (row: number, column: string): boolean => typed.has(cellKey(row, column))

  const others = (row: number) => (column: string) => value(row, column)

  function put(row: number, column: string, text: string): void {
    const key = cellKey(row, column)
    refused.delete(key)
    conflicts.delete(key)
    const saved = savedText(row, column)
    if (text === saved) typed.delete(key)
    else typed.set(key, { row, column, from: saved, to: text })
  }
  function set(row: number, column: GridColumn, text: string, tidy = true): void {
    if (column.readonly) return
    if (tidy) beforePaste.value = null
    put(row, column.key, tidy ? (column.clean?.(text, row, others(row)) ?? text.trim()) : text)
    keepDraft()
  }

  function problem(row: number, column: GridColumn): string | null {
    const key = cellKey(row, column.key)
    const said = refused.get(key)
    if (said) return said
    if (column.readonly || (column.lenient && !typed.has(key))) return null
    return column.check?.(value(row, column.key), others(row), row) ?? null
  }
  /** Problems of rows with a change; what was saved long ago and not touched does not stop a save. */
  const problems = computed(() => {
    const found: Array<{ row: number; column: string; message: string }> = []
    for (const id of new Set([...typed.values()].map((change) => change.row).concat([...refused.keys()].map((key) => Number(key.slice(0, key.indexOf('|'))))))) {
      if (!byId.value.has(id)) continue
      for (const column of options.columns.value) {
        const message = problem(id, column)
        if (message) found.push({ row: id, column: column.key, message })
      }
    }
    return found
  })
  const changes = computed(() => [...typed.values()].filter((change) => byId.value.has(change.row)))
  const dirty = computed(() => changes.value.length > 0)

  /** Copied cells: tabs between columns, line ends between rows. `at` and `down` are what is on screen, in order. */
  function paste(text: string, at: { row: number; column: string }, down: number[], across: GridColumn[]): { filled: number; left: number } {
    const lines = parseCopied(text)
    const [firstRow, firstColumn] = [down.indexOf(at.row), across.findIndex((column) => column.key === at.column)]
    const before: Array<[number, string, string]> = []
    let left = 0
    lines.forEach((line, y) => line.forEach((cell, x) => {
      const row = down[firstRow + y]
      const column = across[firstColumn + x]
      if (row === undefined || !column || column.readonly) {
        if (cell.trim() !== '') left++
        return
      }
      before.push([row, column.key, value(row, column.key)])
      put(row, column.key, column.clean?.(cell, row, others(row)) ?? cell.trim())
    }))
    beforePaste.value = before.length ? before : null
    keepDraft()
    return { filled: before.length, left }
  }
  function undoPaste(): void {
    for (const [row, column, text] of beforePaste.value ?? []) put(row, column, text)
    beforePaste.value = null
    keepDraft()
  }

  /** Take newer saved rows and keep what was typed; a typed cell whose saved text changed is marked. */
  function refresh(fresh: GridRow[]): void {
    rows.value = fresh
    for (const [key, change] of [...typed]) {
      const saved = savedText(change.row, change.column)
      if (!byId.value.has(change.row)) continue
      if (saved === change.to) {
        typed.delete(key)
        conflicts.delete(key)
      } else if (saved !== change.from) {
        conflicts.set(key, saved)
        typed.set(key, { ...change, from: saved })
      }
    }
    keepDraft()
  }

  /** Show what the server found wrong, by cell. */
  function mark(found: Record<string, string>): void {
    refused.clear()
    for (const [key, message] of Object.entries(found)) refused.set(key, message)
  }

  /** Begin with other rows, e.g. another class. What was typed there before and not saved comes back, unless there is no key to keep it under. */
  function start(key: string | null, fresh: GridRow[]): void {
    writeDraft()
    draftKey = null
    for (const map of [typed, refused, conflicts]) map.clear()
    beforePaste.value = null
    draftKey = key === null ? null : storageKey(key)
    for (const change of draftKey ? readDraft(draftKey) : []) typed.set(cellKey(change.row, change.column), change)
    refresh(fresh)
    const known = new Set(options.columns.value.filter((column) => !column.readonly).map((column) => column.key))
    for (const [id, change] of [...typed]) if (!byId.value.has(change.row) || !known.has(change.column)) typed.delete(id)
    restored.value = typed.size
  }

  function discard(): void {
    for (const map of [typed, refused, conflicts]) map.clear()
    beforePaste.value = null
    restored.value = 0
    writeDraft()
  }

  async function save(): Promise<boolean> {
    if (saving.value || !dirty.value || (problems.value.length && !options.recheck)) return false
    if (options.before && !(await options.before())) return false
    saving.value = true
    const sent = changes.value
    try {
      const fresh = await options.save(sent)
      // Something may have been typed while this was on its way; that stays.
      for (const change of sent) if (typed.get(cellKey(change.row, change.column))?.to === change.to) typed.delete(cellKey(change.row, change.column))
      conflicts.clear()
      restored.value = 0
      beforePaste.value = null
      refresh(fresh)
      return true
    } catch (failure) {
      const error = toApiError(failure)
      if (error.status === 409) {
        const fresh = await options.reload().catch(() => null)
        if (fresh) refresh(fresh)
      }
      for (const [key, message] of Object.entries(error.fields)) if (key.includes('|')) refused.set(key, message)
      toast.error(error.isValidation && refused.size ? 'Nothing is saved yet. Correct the marked entries and save again.' : error.message)
      return false
    } finally {
      saving.value = false
    }
  }

  function writeDraft(): void {
    if (!draftKey) return
    try {
      if (typed.size) localStorage.setItem(draftKey, JSON.stringify({ at: Date.now(), changes: [...typed.values()] }))
      else localStorage.removeItem(draftKey)
    } catch {
      // Storage is full or switched off: entering still works, only without a draft.
    }
  }
  const keepDraft = useDebounceFn(writeDraft, 400)
  window.addEventListener('pagehide', writeDraft)
  onScopeDispose(() => {
    window.removeEventListener('pagehide', writeDraft)
    writeDraft()
    draftKey = null
  })

  onBeforeRouteLeave(async () => !dirty.value || confirm({
    title: 'Leave without saving?',
    description: draftKey === null ? 'What you changed is lost.' : `${changes.value.length} ${changes.value.length === 1 ? 'entry is' : 'entries are'} not saved. They stay in this browser for ${KEEP_DRAFT_DAYS} days, so you can come back and finish.`,
    confirmLabel: 'Leave',
    cancelLabel: 'Keep entering',
  }))

  return { columns: options.columns, rows, savedText, value, set, problem, isChanged, others, problems, changes, dirty, saving, conflicts, restored, beforePaste, paste, undoPaste, start, mark, refused, recheck: options.recheck ?? false, refresh, discard, save }
}
export type EntryGridState = ReturnType<typeof useEntryGrid>

/** The rows with entries not saved from before, for a page that has to fetch those rows by number. */
export function draftRows(key: string): number[] {
  return [...new Set(readDraft(storageKey(key)).map((change) => change.row))]
}

/** Someone else signing in on this computer does not get these entries. */
const storageKey = (key: string): string => `entry-grid:${useAuthStore().user?.id ?? 0}:${key}`

function readDraft(key: string): GridChange[] {
  try {
    const draft = JSON.parse(localStorage.getItem(key) ?? 'null') as { at: number; changes: GridChange[] } | null
    return draft && Date.now() - draft.at < KEEP_DRAFT_DAYS * 86_400_000 ? draft.changes : []
  } catch {
    return []
  }
}

/** Cells copied from Excel or Google Sheets. A cell with a line break or quotes comes in "quotes". */
export function parseCopied(text: string): string[][] {
  const lines: string[][] = [['']]
  let quoted = false
  const source = text.replace(/\r\n?/g, '\n').replace(/\n$/, '')
  for (let index = 0; index < source.length; index++) {
    const char = source[index]!
    const line = lines.at(-1)!
    const cell = line.at(-1)!
    if (quoted) {
      if (char !== '"') line[line.length - 1] = cell + char
      else if (source[index + 1] === '"') line[line.length - 1] = cell + source[++index]!
      else quoted = false
    } else if (char === '"' && cell === '') quoted = true
    else if (char === '\t') line.push('')
    else if (char === '\n') lines.push([''])
    else line[line.length - 1] = cell + char
  }
  return lines
}
