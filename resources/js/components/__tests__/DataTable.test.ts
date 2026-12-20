import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import DataTable from '@/components/app/DataTable.vue'
import { ApiError } from '@/lib/errors'
import type { PaginationMeta } from '@/types/api'

const columns = [
  { key: 'name', label: 'Name', sort: true as const, primary: true },
  { key: 'gr_no', label: 'GR no.' },
]
const meta: PaginationMeta = { current_page: 1, from: 1, last_page: 1, per_page: 25, to: 2, total: 2, path: '' }
const rows = [
  { id: 1, name: 'Ali Tariq', gr_no: 'GR-101' },
  { id: 2, name: 'Sara Tariq', gr_no: 'GR-102' },
]

function mountTable(props: Record<string, unknown>) {
  return mount(DataTable, {
    props: {
      columns, rows: [], rowKey: 'id', meta: null, loading: false, error: null, caption: 'Students',
      sortDirection: () => null, page: 1, perPage: 25, ...props,
    },
    global: { stubs: { TablePagination: true } },
  })
}

describe('DataTable', () => {
  it('shows rows and sorts by a header', async () => {
    const wrapper = mountTable({ rows, meta, sortDirection: (column: string) => (column === 'name' ? 'asc' : null) })
    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
    expect(wrapper.get('th').attributes('aria-sort')).toBe('ascending')

    await wrapper.get('th button').trigger('click')
    expect(wrapper.emitted('sort')).toEqual([['name']])
  })

  it('shows the empty state, and a clear button when filters hide everything', async () => {
    expect(mountTable({ meta: { ...meta, total: 0 }, emptyTitle: 'No students yet' }).text()).toContain('No students yet')

    const filtered = mountTable({ meta: { ...meta, total: 0 }, filtered: true })
    expect(filtered.text()).toContain('Nothing matches these filters')
    await filtered.findAll('button').find((b) => b.text() === 'Clear filters')!.trigger('click')
    expect(filtered.emitted('clearFilters')).toHaveLength(1)
  })

  it('offers to retry when loading failed', async () => {
    const wrapper = mountTable({ error: new ApiError('Could not reach the server.', 0) })
    expect(wrapper.text()).toContain('Could not reach the server.')
    await wrapper.get('button').trigger('click')
    expect(wrapper.emitted('retry')).toHaveLength(1)
  })

  it('shows loading rows without flashing the empty state', () => {
    const wrapper = mountTable({ loading: true })
    expect(wrapper.text()).not.toContain('Nothing here yet')
    expect(wrapper.findAll('tbody tr')).toHaveLength(6)
  })
})
