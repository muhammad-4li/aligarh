/** Shapes returned by /spa-api/v1. Keep in step with the OpenAPI document (spa-api-docs.json). */

export interface ApiResource<T> {
  data: T
}

export interface PaginationMeta {
  current_page: number
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
  path: string
}

export interface Paginated<T> {
  data: T[]
  links: { first: string | null; last: string | null; prev: string | null; next: string | null }
  meta: PaginationMeta
}

/** Query string accepted by every list endpoint (App\Support\ListQuery). */
export interface ListParams {
  search?: string
  /** Column name, "-" in front for descending: "-date_of_admission". */
  sort?: string
  filter?: Record<string, string | number | Array<string | number> | null | undefined>
  page?: number
  per_page?: number
}

export interface AcademicSession {
  id: number
  title: string
  start: string | null
  end: string | null
}

export interface Me {
  user: {
    id: number
    name: string
    email: string
    /** The teacher's or employee's own name, when the sign-in belongs to one. */
    full_name?: string | null
    photo_url?: string | null
    type: 'employee' | 'teacher'
    is_developer: boolean
  }
  school: {
    id: string
    name: string | null
    title: string | null
    logo_url: string | null
    /** For the letterhead on printed pages. */
    address?: string | null
    phone?: string | null
    email?: string | null
    /** How the school shows dates and times (dayjs patterns), from System settings > Display. */
    date_format?: string
    time_format?: string
  }
  academic_session: AcademicSession | null
  academic_sessions: AcademicSession[]
  permissions: string[]
  /** What each kind of upload accepts (config/files.php). */
  uploads?: Partial<Record<'photo' | 'logo', { max_kb: number; types: string[] }>>
  /** Set while someone with "log in as" is acting as this user: who to go back to. */
  acting_for?: { id: number; name: string } | null
}

export interface Message {
  message: string
}
