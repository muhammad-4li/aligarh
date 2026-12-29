import { download } from '@/lib/download'
import { http } from '@/lib/http'
import type { ApiResource } from '@/types/api'
import type { ImportCheck, ImportRowsInput, ImportRun, ImportSetup, ImportType } from './types'

export async function getImportSetup(type: ImportType): Promise<ImportSetup> {
  const { data } = await http.get<ApiResource<ImportSetup>>(`/imports/${type}`)
  return data.data
}

export function downloadTemplate(type: ImportType): Promise<void> {
  return download(`/imports/${type}/template`, `${type}.xlsx`)
}

export async function readImport(type: ImportType, file: File): Promise<{ ignored: string[]; check: ImportCheck }> {
  const body = new FormData()
  body.append('file', file)
  const { data } = await http.post<ApiResource<{ ignored: string[]; check: ImportCheck }>>(`/imports/${type}/read`, body)
  return data.data
}

export async function checkImport(type: ImportType, payload: ImportRowsInput): Promise<ImportCheck> {
  const { data } = await http.post<ApiResource<ImportCheck>>(`/imports/${type}/check`, payload)
  return data.data
}

export async function saveImport(type: ImportType, payload: ImportRowsInput): Promise<ImportRun> {
  const { data } = await http.post<ApiResource<ImportRun>>(`/imports/${type}`, payload)
  return data.data
}

export async function undoImport(id: number): Promise<void> {
  await http.delete(`/imports/runs/${id}`)
}
