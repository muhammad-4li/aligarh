import { watchDebounced } from '@vueuse/core'
import { computed, reactive, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery } from 'vue-router'
import { toApiError, type ApiError } from '@/lib/errors'
import type { ListParams, Paginated, PaginationMeta } from '@/types/api'

export interface UseTableOptions {
  /** e.g. "name" or "-date_of_admission". */
  defaultSort?: string
  perPage?: number
  /** Filters the page starts with (also the "Clear filters" target). */
  filters?: Record<string, string | undefined>
  /** Keep search, sort, filters and page in the address bar, so Back and shared links keep them. */
  syncWithUrl?: boolean
}

/**
 * State and loading for one server-side list (App\Support\ListQuery on the server).
 * A new search or filter goes back to page 1; an older answer never overwrites a newer one.
 */
export function useTable<T>(fetcher: (params: ListParams) => Promise<Paginated<T>>, options: UseTableOptions = {}) {
  const route = useRoute()
  const router = useRouter()
  const sync = options.syncWithUrl ?? true
  const defaultFilters = { ...(options.filters ?? {}) }
  const query = sync ? route.query : {}

  const state = reactive({
    search: str(query.search) ?? '',
    sort: str(query.sort) ?? options.defaultSort ?? '',
    page: Number(str(query.page) ?? 1) || 1,
    perPage: Number(str(query.per_page) ?? options.perPage ?? 25) || 25,
    filters: { ...defaultFilters, ...filtersFromQuery(query) } as Record<string, string | undefined>,
  })

  const rows = shallowRef<T[]>([])
  const meta = ref<PaginationMeta | null>(null)
  const loading = ref(false)
  const error = ref<ApiError | null>(null)
  let requestNumber = 0

  const hasFilters = computed(
    () => state.search !== '' || Object.entries(state.filters).some(([key, value]) => (value ?? '') !== (defaultFilters[key] ?? '')),
  )

  async function load(): Promise<void> {
    const mine = ++requestNumber
    loading.value = true
    error.value = null
    try {
      const result = await fetcher({
        search: state.search || undefined,
        sort: state.sort || undefined,
        page: state.page,
        per_page: state.perPage,
        filter: state.filters,
      })
      if (mine !== requestNumber) return
      rows.value = result.data
      meta.value = result.meta
      // Deleting the last row of the last page: step back a page.
      if (result.data.length === 0 && state.page > 1 && result.meta.last_page < state.page) {
        state.page = result.meta.last_page
      }
    } catch (failure) {
      if (mine !== requestNumber) return
      error.value = toApiError(failure)
    } finally {
      if (mine === requestNumber) loading.value = false
    }
  }

  function toggleSort(column: string): void {
    state.sort = state.sort === column ? `-${column}` : state.sort === `-${column}` ? (options.defaultSort ?? '') : column
  }

  function sortDirection(column: string): 'asc' | 'desc' | null {
    if (state.sort === column) return 'asc'
    if (state.sort === `-${column}`) return 'desc'
    return null
  }

  function clearFilters(): void {
    state.search = ''
    state.filters = { ...defaultFilters }
  }

  /** Put some filters back to what the page starts with, e.g. when a filter's tag is removed. */
  function removeFilters(keys: string[]): void {
    state.filters = { ...state.filters, ...Object.fromEntries(keys.map((key) => [key, defaultFilters[key]])) }
  }

  // Search waits for the user to stop typing; everything else loads straight away.
  watchDebounced(() => state.search, () => (state.page === 1 ? load() : (state.page = 1)), { debounce: 300 })
  watch(() => JSON.stringify(state.filters), () => (state.page === 1 ? load() : (state.page = 1)))
  watch(() => state.perPage, () => (state.page === 1 ? load() : (state.page = 1)))
  watch(() => [state.page, state.sort], () => load())

  if (sync) {
    watch(
      () => ({ ...state, filters: { ...state.filters } }),
      () => {
        const next: Record<string, string> = {}
        if (state.search) next.search = state.search
        if (state.sort && state.sort !== options.defaultSort) next.sort = state.sort
        if (state.page > 1) next.page = String(state.page)
        if (state.perPage !== (options.perPage ?? 25)) next.per_page = String(state.perPage)
        for (const [key, value] of Object.entries(state.filters)) {
          if (value && value !== defaultFilters[key]) next[`filter.${key}`] = value
        }
        void router.replace({ query: next })
      },
      { deep: true },
    )
  }

  void load()

  return { state, rows, meta, loading, error, hasFilters, load, toggleSort, sortDirection, clearFilters, removeFilters }
}

function str(value: LocationQuery[string] | undefined): string | undefined {
  const first = Array.isArray(value) ? value[0] : value
  return typeof first === 'string' && first !== '' ? first : undefined
}

function filtersFromQuery(query: LocationQuery): Record<string, string> {
  const filters: Record<string, string> = {}
  for (const [key, value] of Object.entries(query)) {
    const field = key.startsWith('filter.') ? key.slice('filter.'.length) : null
    const text = str(value)
    if (field && text) filters[field] = text
  }
  return filters
}
