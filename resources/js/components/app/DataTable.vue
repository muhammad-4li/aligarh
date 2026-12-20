<script setup lang="ts" generic="T extends Record<string, unknown>">
import { ArrowDown, ArrowUp, ArrowUpDown, SearchX, TriangleAlert } from '@lucide/vue'
import Button from '@/components/ui/Button.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import { cn } from '@/lib/cn'
import type { ApiError } from '@/lib/errors'
import type { PaginationMeta } from '@/types/api'
import type { Column } from './types'
import EmptyState from './EmptyState.vue'
import TablePagination from './TablePagination.vue'

/**
 * Every list in the app: sortable headers, loading rows, empty/error states and paging.
 * Below 768 px each row turns into a card. Cell content: #cell-<key>="{ row }" slots.
 */
const props = defineProps<{
  columns: Column[]
  rows: T[]
  rowKey: keyof T & string
  meta: PaginationMeta | null
  loading: boolean
  error: ApiError | null
  sortDirection: (column: string) => 'asc' | 'desc' | null
  emptyTitle?: string
  emptyDescription?: string
  /** Shown when filters hide every row. */
  filtered?: boolean
  caption: string
}>()
const emit = defineEmits<{ sort: [column: string]; retry: []; clearFilters: [] }>()
const page = defineModel<number>('page', { required: true })
const perPage = defineModel<number>('perPage', { required: true })

function sortKey(column: Column): string | null {
  if (!column.sort) return null
  return column.sort === true ? column.key : column.sort
}

function ariaSort(column: Column): 'ascending' | 'descending' | 'none' | undefined {
  const key = sortKey(column)
  if (!key) return undefined
  const direction = props.sortDirection(key)
  return direction === 'asc' ? 'ascending' : direction === 'desc' ? 'descending' : 'none'
}

const alignClass = (align?: Column['align']) => (align === 'right' ? 'text-right' : align === 'center' ? 'text-center' : 'text-left')
</script>

<template>
  <div class="overflow-hidden rounded-lg border bg-card shadow-xs">
    <div v-if="$slots.toolbar" class="flex flex-wrap items-center gap-2 border-b p-3"><slot name="toolbar" /></div>

    <div v-if="error && rows.length === 0" class="p-2">
      <EmptyState :icon="TriangleAlert" title="The list could not be loaded" :description="error.message">
        <Button variant="outline" @click="emit('retry')">Try again</Button>
      </EmptyState>
    </div>

    <template v-else>
      <!-- Table from 768 px up -->
      <div class="hidden overflow-x-auto md:block" :aria-busy="loading">
        <table class="w-full text-sm">
          <caption class="sr-only">{{ caption }}</caption>
          <thead class="bg-muted/60 text-xs text-muted-foreground uppercase">
            <tr>
              <th
                v-for="column in columns"
                :key="column.key"
                scope="col"
                :aria-sort="ariaSort(column)"
                :class="cn('h-10 px-4 font-semibold tracking-wide whitespace-nowrap', alignClass(column.align), column.class)"
              >
                <button
                  v-if="sortKey(column)"
                  type="button"
                  class="-mx-1 inline-flex items-center gap-1 rounded px-1 uppercase hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
                  @click="emit('sort', sortKey(column)!)"
                >
                  {{ column.label }}
                  <ArrowUp v-if="sortDirection(sortKey(column)!) === 'asc'" class="size-3.5" aria-hidden="true" />
                  <ArrowDown v-else-if="sortDirection(sortKey(column)!) === 'desc'" class="size-3.5" aria-hidden="true" />
                  <ArrowUpDown v-else class="size-3.5 opacity-40" aria-hidden="true" />
                </button>
                <template v-else>{{ column.label }}</template>
              </th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <template v-if="loading && rows.length === 0">
              <tr v-for="n in 6" :key="n">
                <td v-for="column in columns" :key="column.key" :class="cn('px-4 py-3', column.class)"><Skeleton class="h-4 w-3/4" /></td>
              </tr>
            </template>
            <tr
              v-for="row in rows"
              v-else
              :key="String(row[rowKey])"
              :class="cn('transition-colors hover:bg-muted/40', loading && 'opacity-60')"
            >
              <td v-for="column in columns" :key="column.key" :class="cn('px-4 py-3 align-middle', alignClass(column.align), column.class)">
                <slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '–' }}</slot>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Cards below 768 px -->
      <ul class="divide-y md:hidden" :aria-busy="loading" :aria-label="caption">
        <template v-if="loading && rows.length === 0">
          <li v-for="n in 4" :key="n" class="grid gap-2 p-4"><Skeleton class="h-4 w-1/2" /><Skeleton class="h-3 w-3/4" /></li>
        </template>
        <li v-for="row in rows" v-else :key="String(row[rowKey])" :class="cn('grid gap-1.5 p-4', loading && 'opacity-60')">
          <template v-for="column in columns" :key="column.key">
            <div v-if="column.primary" class="font-medium"><slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '–' }}</slot></div>
            <div v-else class="flex items-baseline justify-between gap-4 text-sm">
              <span class="text-muted-foreground">{{ column.label }}</span>
              <span class="text-right"><slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '–' }}</slot></span>
            </div>
          </template>
        </li>
      </ul>

      <EmptyState
        v-if="!loading && rows.length === 0"
        :icon="SearchX"
        :title="filtered ? 'Nothing matches these filters' : (emptyTitle ?? 'Nothing here yet')"
        :description="filtered ? 'Try other words, or clear the filters.' : emptyDescription"
      >
        <Button v-if="filtered" variant="outline" @click="emit('clearFilters')">Clear filters</Button>
        <slot v-else name="empty-actions" />
      </EmptyState>

      <TablePagination v-if="meta && (meta.total > 0 || page > 1)" v-model:page="page" v-model:per-page="perPage" :meta="meta" />
    </template>
  </div>
</template>
