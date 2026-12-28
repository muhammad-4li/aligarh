import { ref } from 'vue'
import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'

/** A new GR number is gr_prefix + the section's gr_part + "-" + the number typed. */
export interface ClassOption {
  id: number
  name: string
  gr_prefix: string
  sections: Array<{ id: number; name: string; gr_part: string }>
}

const classes = ref<ClassOption[]>([])
let pending: Promise<ClassOption[]> | null = null

/** Classes with sections, loaded once per page load and shared by every screen. */
export function useClassOptions() {
  if (!pending) {
    pending = http
      .get<ApiResource<ClassOption[]>>('/lookups/classes')
      .then(({ data }) => (classes.value = data.data))
      .catch((error) => {
        pending = null
        throw error
      })
    // Whoever needs to know waits for `ready`; for the rest the choices just stay empty.
    pending.catch(() => undefined)
  }
  return { classes, ready: pending }
}

/** Load the classes again after one is added or changed, so every screen shows the change. */
export function refreshClassOptions(): Promise<ClassOption[]> {
  pending = null
  return useClassOptions().ready
}
