import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { DashboardData } from './types'

export async function fetchDashboard(): Promise<DashboardData> {
  const { data } = await http.get<ApiResource<DashboardData>>('/dashboard')
  return data.data
}
