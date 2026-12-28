import { computed, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { DateRangeValue } from '@/components/app/DateRangeInput.vue'
import { toApiError, type ApiError } from '@/lib/errors'
import type { ReportQuery } from './types'

/**
 * Loads a report and keeps what it covers (dates, class, section) in the address, so a report can be
 * bookmarked and Back works. Loads again whenever that changes.
 */
export function useReport<T>(load: (query: ReportQuery) => Promise<T>, source: () => unknown = () => null) {
  const route = useRoute()
  const router = useRouter()
  const day = (key: string) => (/^\d{4}-\d{2}-\d{2}$/.test(String(route.query[key] ?? '')) ? String(route.query[key]) : undefined)
  const id = (key: string) => (/^\d+$/.test(String(route.query[key] ?? '')) ? Number(route.query[key]) : undefined)
  const query = computed<ReportQuery>(() => ({ from: day('from'), to: day('to'), section_id: id('section'), class_id: id('class') }))

  const data = shallowRef<T | null>(null)
  const loading = ref(true)
  const error = ref<ApiError | null>(null)
  let request = 0
  async function reload(): Promise<void> {
    const mine = ++request
    loading.value = true
    error.value = null
    try {
      const result = await load(query.value)
      if (mine === request) data.value = result
    } catch (failure) {
      if (mine === request) {
        error.value = toApiError(failure)
        data.value = null
      }
    } finally {
      if (mine === request) loading.value = false
    }
  }
  watch(() => JSON.stringify([query.value, source()]), reload, { immediate: true })

  async function change(patch: Record<string, string | number | null | undefined>): Promise<void> {
    const next: Record<string, string> = {}
    for (const [key, value] of Object.entries({ ...route.query, ...patch })) if (value !== null && value !== undefined && value !== '') next[key] = String(value)
    await router.replace({ query: next })
  }
  const dates = computed<DateRangeValue>({
    get: () => ({ from: query.value.from ?? null, to: query.value.to ?? null }),
    set: (value) => void change({ from: value.from, to: value.to }),
  })
  /** What to pass on in links to other reports, so they cover the same days. */
  const sameDates = computed(() => ({ ...(query.value.from ? { from: query.value.from } : {}), ...(query.value.to ? { to: query.value.to } : {}) }))

  return { data, loading, error, reload, query, change, dates, sameDates }
}
