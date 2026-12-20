import { describe, expect, it } from 'vitest'
import { allows } from '../permissions'

describe('allows', () => {
  const granted = new Set(['students.index', 'fee.index'])

  it('needs the permission, or any of several', () => {
    expect(allows(granted, 'students.index')).toBe(true)
    expect(allows(granted, 'users.index')).toBe(false)
    expect(allows(granted, ['users.index', 'fee.index'])).toBe(true)
  })

  it('lets pages without a permission through', () => {
    expect(allows(granted, undefined)).toBe(true)
    expect(allows(granted, [])).toBe(true)
  })
})
