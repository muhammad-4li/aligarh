import { ref } from 'vue'
import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'

export interface ClassOption {
  id: number
  name: string
  sections: Array<{ id: number; name: string }>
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
  }
  return { classes, ready: pending }
}
