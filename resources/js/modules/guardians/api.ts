import { http } from '@/lib/http'
import type { GuardianOption } from '@/lib/lookups/guardians'
import type { ApiResource } from '@/types/api'

export interface NewGuardian {
  name: string
  phone: string | null
  email: string | null
  profession: string | null
  address: string | null
  income: number | null
}

export async function addGuardian(payload: NewGuardian): Promise<GuardianOption> {
  const { data } = await http.post<ApiResource<GuardianOption>>('/guardians', payload)
  return data.data
}
