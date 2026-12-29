import { formatPhone } from '@/lib/contact'
import { ref } from 'vue'
import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'

export interface GuardianOption {
  id: number
  name: string
  phone: string | null
  email: string | null
}

const guardians = ref<GuardianOption[]>([])
let pending: Promise<GuardianOption[]> | null = null

/** Every guardian, loaded once per page load. `add` puts a newly added one in the shared list. */
export function useGuardianOptions() {
  if (!pending) {
    pending = http
      .get<ApiResource<GuardianOption[]>>('/lookups/guardians')
      .then(({ data }) => (guardians.value = data.data))
      .catch((error) => {
        pending = null
        throw error
      })
  }

  function add(guardian: GuardianOption): void {
    guardians.value = [...guardians.value, guardian].sort((a, b) => a.name.localeCompare(b.name))
  }

  return { guardians, ready: pending, add }
}

/** "Tariq Mehmood · 0300-1234567", so two guardians with the same name can be told apart. */
export function guardianLabel(guardian: GuardianOption): string {
  return [guardian.name, formatPhone(guardian.phone) || guardian.email].filter(Boolean).join(' · ')
}
