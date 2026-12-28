import { ref } from 'vue'
import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'

export interface TeacherOption {
  id: number
  name: string
}

const teachers = ref<TeacherOption[]>([])
let pending: Promise<TeacherOption[]> | null = null

/** Every teacher, loaded once per page load, for choosing a class, section or subject teacher. */
export function useTeacherOptions() {
  if (!pending) {
    pending = http
      .get<ApiResource<TeacherOption[]>>('/lookups/teachers')
      .then(({ data }) => (teachers.value = data.data))
      .catch((error) => {
        pending = null
        throw error
      })
    // Whoever needs to know waits for `ready`; for the rest the choices just stay empty.
    pending.catch(() => undefined)
  }
  return { teachers, ready: pending }
}
