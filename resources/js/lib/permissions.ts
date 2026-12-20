/**
 * Permission names are the legacy route names ("students.index"). The server always checks again;
 * these helpers only decide what to show.
 */
export type PermissionRule = string | string[] | undefined

/** Stands for "the user has the Developer role" (academic sessions are for developers only). */
export const DEVELOPER = '@developer'

export function allows(granted: ReadonlySet<string>, rule: PermissionRule): boolean {
  if (rule === undefined) return true
  const any = Array.isArray(rule) ? rule : [rule]
  return any.length === 0 || any.some((name) => granted.has(name))
}
