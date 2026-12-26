import { useAuthStore } from '@/stores/auth'

export type UploadKind = 'photo' | 'logo'
export interface UploadLimit {
  max_kb: number
  types: string[]
}

/** The server's own limits (config/files.php), sent with /me; these only fill in before sign-in. */
const FALLBACK: Record<UploadKind, UploadLimit> = {
  photo: { max_kb: 8192, types: ['image/jpeg', 'image/png', 'image/webp'] },
  logo: { max_kb: 2048, types: ['image/jpeg', 'image/png', 'image/webp'] },
}

export function uploadLimit(kind: UploadKind): UploadLimit {
  return useAuthStore().me?.uploads?.[kind] ?? FALLBACK[kind]
}

export function sizeLabel(kb: number): string {
  if (kb < 1024) return `${kb} KB`
  const mb = kb / 1024
  return `${Number.isInteger(mb) ? mb : mb.toFixed(1)} MB`
}

export function typesLabel(types: string[]): string {
  const names = [...new Set(types.map((type) => ({ 'image/jpeg': 'JPG', 'image/png': 'PNG', 'image/webp': 'WebP', 'image/gif': 'GIF' })[type] ?? type))]
  return names.length > 1 ? `${names.slice(0, -1).join(', ')} or ${names.at(-1)}` : (names[0] ?? '')
}

/** "JPG, PNG or WebP, up to 8 MB" for the hint under an upload box. */
export function uploadHint(kind: UploadKind): string {
  const limit = uploadLimit(kind)
  return `${typesLabel(limit.types)}, up to ${sizeLabel(limit.max_kb)}`
}

/** Checks a chosen file before it is sent; gives the message to show, or null when it is fine. The server checks again. */
export function checkUpload(file: File, kind: UploadKind): string | null {
  const limit = uploadLimit(kind)
  if (!limit.types.includes(file.type)) return `Choose a picture: ${typesLabel(limit.types)}.`
  if (file.size > limit.max_kb * 1024) return `The picture must be ${sizeLabel(limit.max_kb)} or smaller.`
  return null
}
