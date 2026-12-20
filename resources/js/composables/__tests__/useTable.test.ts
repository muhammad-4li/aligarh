import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'
import type { ListParams, Paginated } from '@/types/api'
import { useTable } from '../useTable'

type Row = { id: number; name: string }

function page(names: string[], current = 1): Paginated<Row> {
  return {
    data: names.map((name, index) => ({ id: index + 1, name })),
    links: { first: null, last: null, prev: null, next: null },
    meta: { current_page: current, from: 1, last_page: 3, per_page: 25, to: names.length, total: 60, path: '' },
  }
}

async function setup(fetcher: (params: ListParams) => Promise<Paginated<Row>>, start = '/') {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { render: () => null } }] })
  await router.push(start)
  let table!: ReturnType<typeof useTable<Row>>
  const Host = defineComponent({
    setup() {
      table = useTable(fetcher, { defaultSort: 'name', filters: { status: 'active' } })
      return () => h('div')
    },
  })
  mount(Host, { global: { plugins: [router] } })
  await flushPromises()
  return { table, router }
}

describe('useTable', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => vi.useRealTimers())

  it('loads the first page with the default sort and filters', async () => {
    const fetcher = vi.fn().mockResolvedValue(page(['Ali']))
    const { table } = await setup(fetcher)

    expect(fetcher).toHaveBeenCalledWith({ search: undefined, sort: 'name', page: 1, per_page: 25, filter: { status: 'active' } })
    expect(table.rows.value).toEqual([{ id: 1, name: 'Ali' }])
    expect(table.hasFilters.value).toBe(false)
  })

  it('waits for typing to stop, then searches from page 1 and keeps it in the address', async () => {
    const fetcher = vi.fn().mockResolvedValue(page(['Ali']))
    const { table, router } = await setup(fetcher, '/?page=3')
    fetcher.mockClear()

    table.state.search = 'a'
    table.state.search = 'al'
    await vi.advanceTimersByTimeAsync(350)
    await flushPromises()

    expect(fetcher).toHaveBeenCalledTimes(1)
    expect(fetcher.mock.calls[0]![0]).toMatchObject({ search: 'al', page: 1 })
    expect(router.currentRoute.value.query).toEqual({ search: 'al' })
    expect(table.hasFilters.value).toBe(true)
  })

  it('never shows an older answer over a newer one', async () => {
    let resolveSlow!: (value: Paginated<Row>) => void
    const fetcher = vi
      .fn()
      .mockResolvedValueOnce(page(['first']))
      .mockReturnValueOnce(new Promise((resolve) => (resolveSlow = resolve)))
      .mockResolvedValueOnce(page(['fast']))
    const { table } = await setup(fetcher)

    table.state.sort = '-name'
    await flushPromises()
    table.state.page = 2
    await flushPromises()
    resolveSlow(page(['slow']))
    await flushPromises()

    expect(table.rows.value.map((row) => row.name)).toEqual(['fast'])
  })

  it('cycles a column through ascending, descending and default', async () => {
    const { table } = await setup(vi.fn().mockResolvedValue(page([])))
    table.toggleSort('gr_no')
    expect(table.state.sort).toBe('gr_no')
    table.toggleSort('gr_no')
    expect(table.state.sort).toBe('-gr_no')
    table.toggleSort('gr_no')
    expect(table.state.sort).toBe('name')
  })

  it('reads filters back from the address', async () => {
    const fetcher = vi.fn().mockResolvedValue(page([]))
    await setup(fetcher, '/?filter.class_id=3&sort=-name')
    expect(fetcher.mock.calls[0]![0]).toMatchObject({ sort: '-name', filter: { status: 'active', class_id: '3' } })
  })
})
