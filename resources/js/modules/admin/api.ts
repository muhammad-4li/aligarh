import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type {
  AlertSetting, DisplaySettings, GeneralSettingsInput, IntegrationSettingsInput, ModuleSettings, PermissionGroup, RoleDetail, RoleSummary, SchoolSettings,
  StaffUser, StaffUserInput, StaffUserOptions, StaffUserUpdate,
} from './types'

export async function listUsers(params: ListParams): Promise<Paginated<StaffUser>> {
  const { data } = await http.get<Paginated<StaffUser>>('/users', { params: listQuery({ ...params }) })
  return data
}

export async function getUserOptions(): Promise<StaffUserOptions> {
  const { data } = await http.get<ApiResource<StaffUserOptions>>('/users/options')
  return data.data
}

export async function addUser(payload: StaffUserInput): Promise<StaffUser> {
  const { data } = await http.post<ApiResource<StaffUser>>('/users', payload)
  return data.data
}

export async function updateUser(id: number, payload: StaffUserUpdate): Promise<StaffUser> {
  const { data } = await http.put<ApiResource<StaffUser>>(`/users/${id}`, payload)
  return data.data
}

export async function listRoles(): Promise<RoleSummary[]> {
  const { data } = await http.get<ApiResource<RoleSummary[]>>('/roles')
  return data.data
}

export async function getRole(id: number): Promise<RoleDetail> {
  const { data } = await http.get<ApiResource<RoleDetail>>(`/roles/${id}`)
  return data.data
}

export async function getPermissionCatalogue(): Promise<PermissionGroup[]> {
  const { data } = await http.get<ApiResource<PermissionGroup[]>>('/roles/permissions')
  return data.data
}

export async function saveRole(id: number | null, payload: { name?: string; permissions: string[]; apply_to_all_roles?: boolean }): Promise<RoleDetail> {
  const { data } = id ? await http.put<ApiResource<RoleDetail>>(`/roles/${id}`, payload) : await http.post<ApiResource<RoleDetail>>('/roles', payload)
  return data.data
}

export async function getSettings(): Promise<SchoolSettings> {
  const { data } = await http.get<ApiResource<SchoolSettings>>('/settings')
  return data.data
}

export async function saveGeneralSettings(payload: GeneralSettingsInput): Promise<SchoolSettings> {
  const { data } = await http.put<ApiResource<SchoolSettings>>('/settings/general', payload)
  return data.data
}

export async function saveDisplaySettings(payload: DisplaySettings): Promise<SchoolSettings> {
  const { data } = await http.put<ApiResource<SchoolSettings>>('/settings/display', payload)
  return data.data
}

export async function uploadLogo(logo: File): Promise<SchoolSettings> {
  const body = new FormData()
  body.append('logo', logo)
  const { data } = await http.post<ApiResource<SchoolSettings>>('/settings/logo', body)
  return data.data
}

export async function removeLogo(): Promise<SchoolSettings> {
  const { data } = await http.delete<ApiResource<SchoolSettings>>('/settings/logo')
  return data.data
}

export async function saveIntegrations(payload: IntegrationSettingsInput): Promise<SchoolSettings> {
  const { data } = await http.put<ApiResource<SchoolSettings>>('/settings/integrations', payload)
  return data.data
}

export async function saveAlerts(alerts: Array<Pick<AlertSetting, 'id' | 'mail' | 'sms' | 'whatsapp'>>): Promise<SchoolSettings> {
  const { data } = await http.put<ApiResource<SchoolSettings>>('/settings/notifications', { alerts })
  return data.data
}

export async function getModuleSettings(): Promise<ModuleSettings> {
  const { data } = await http.get<ApiResource<ModuleSettings>>('/settings/modules')
  return data.data
}

export async function saveModuleSettings(permissions: string[]): Promise<ModuleSettings> {
  const { data } = await http.put<ApiResource<ModuleSettings>>('/settings/modules', { permissions })
  return data.data
}

/** Sign in as another staff user. The page reloads afterwards so every screen starts as that user. */
export async function loginAs(id: number): Promise<void> {
  await http.post(`/users/${id}/login-as`)
}

export async function backToMyAccount(): Promise<void> {
  await http.post('/me/back')
}
