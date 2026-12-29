import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { confirmState, settleConfirm } from '@/composables/useConfirm'
import { ApiError } from '@/lib/errors'
import * as api from '../api'
import ImportPage from '../pages/ImportPage.vue'
import type { ImportCheck, ImportRun, ImportSetup } from '../types'

const run: ImportRun = { id: 7, file_name: 'students.xlsx', rows: 2, by: 'admin', at: '2025-10-20T09:00:00+05:00', undone_at: null }
const setup = (recent: ImportRun[] = []): ImportSetup => ({
  most_rows: 1000, recent,
  columns: [
    { key: 'gr_number', label: 'GR number', required: true, kind: 'text', hint: null, options: [] },
    { key: 'name', label: 'Student name', required: true, kind: 'text', hint: null, options: [] },
    { key: 'date_of_birth', label: 'Date of birth', required: true, kind: 'date', hint: null, options: [] },
    { key: 'class', label: 'Class', required: true, kind: 'choice', hint: null, options: ['Class 1', 'Class 2'] },
  ],
})
const result = (changes: Partial<ImportCheck> = {}): ImportCheck => ({
  rows: [
    { id: 2, cells: { gr_number: '1501', name: 'Usman Raza', date_of_birth: '2018-03-25', class: 'Class 1' } },
    { id: 3, cells: { gr_number: '1502', name: 'Hira Raza', date_of_birth: '2019-01-02', class: 'Class 9' } },
  ],
  problems: {}, blocker: null, summary: ['2 students in 1 class', '1 new guardian'], notes: [], questions: [], ready: true, ...changes,
})

async function open() {
  setActivePinia(createPinia())
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: ImportPage, props: { type: 'students' } }, { path: '/students', name: 'students', component: { template: '<p />' } }] })
  await router.push('/')
  const wrapper = mount(RouterView, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  const choose = async (name = 'students.xlsx') => {
    const input = wrapper.get<HTMLInputElement>('input[type=file]')
    Object.defineProperty(input.element, 'files', { value: [new File(['x'], name)], configurable: true })
    await input.trigger('change')
    await flushPromises()
  }
  const button = (text: string) => wrapper.findAll('button').find((item) => item.text().includes(text))!
  return { wrapper, router, choose, button }
}

describe('Import page', () => {
  beforeEach(() => void vi.spyOn(api, 'getImportSetup').mockResolvedValue(setup()))
  afterEach(() => {
    document.body.innerHTML = ''
    vi.restoreAllMocks()
  })

  it('shows the mistakes, checks corrected rows again, then adds them', async () => {
    vi.spyOn(api, 'readImport').mockResolvedValue({ ignored: ['House'], check: result({ problems: { '3|class': 'There is no such class.' }, ready: false }) })
    const again = vi.spyOn(api, 'checkImport').mockImplementation(async (_type, payload) => result({ rows: payload.rows }))
    const save = vi.spyOn(api, 'saveImport').mockResolvedValue(run)
    const { wrapper, choose, button } = await open()
    await choose()

    expect(wrapper.text()).toContain('1 entry needs correcting')
    expect(wrapper.text()).toContain('no such columns: House')
    // Only the row to correct is listed at first; its unknown class still shows.
    expect(wrapper.findAll('tbody tr')).toHaveLength(1)
    expect(wrapper.text()).toContain('There is no such class.')
    expect(wrapper.get<HTMLSelectElement>('[data-cell="3|class"]').element.value).toBe('Class 9')
    expect(button('Add 2 students').attributes('disabled')).toBeDefined()

    await wrapper.get('[data-cell="3|class"]').setValue('Class 2')
    await button('Check again').trigger('click')
    await flushPromises()
    expect(again.mock.lastCall![1].rows[1]!.cells.class).toBe('Class 2')
    expect(wrapper.text()).toContain('Every row is right')
    expect(wrapper.findAll('tbody tr')).toHaveLength(2)

    await button('Add 2 students').trigger('click')
    expect(confirmState.title).toBe('Add 2 students?')
    settleConfirm(true)
    await flushPromises()
    expect(save.mock.lastCall![1]).toMatchObject({ file_name: 'students.xlsx', rows: [{ id: 2 }, { id: 3, cells: { class: 'Class 2' } }] })
    expect(wrapper.text()).toContain('2 students added')
    expect(wrapper.find('[data-cell]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('takes typed rows without a file, and leaves the empty ones out', async () => {
    const again = vi.spyOn(api, 'checkImport').mockImplementation(async (_type, payload) => result({ rows: payload.rows, summary: ['2 students'] }))
    const save = vi.spyOn(api, 'saveImport').mockResolvedValue(run)
    const { wrapper, button } = await open()
    await button('type them here').trigger('click')
    expect(wrapper.findAll('tbody tr')).toHaveLength(15)
    await wrapper.get('[data-cell="1|name"]').setValue('Usman Raza')
    await button('More rows').trigger('click')
    expect(wrapper.findAll('tbody tr')).toHaveLength(30)
    expect(wrapper.get<HTMLInputElement>('[data-cell="1|name"]').element.value).toBe('Usman Raza')
    await wrapper.get('[data-cell="4|name"]').setValue('Hira Raza')
    await button('Check').trigger('click')
    await flushPromises()
    expect(again.mock.lastCall![1].rows.map((row) => [row.id, row.cells.name])).toEqual([[1, 'Usman Raza'], [4, 'Hira Raza']])
    expect(wrapper.findAll('tbody tr')).toHaveLength(30)

    await button('Add 2 students').trigger('click')
    settleConfirm(true)
    await flushPromises()
    expect(save.mock.lastCall![1]).toMatchObject({ file_name: null, rows: [{ id: 1 }, { id: 4 }] })
    wrapper.unmount()
  })

  it('waits for the answers', async () => {
    const question = { key: 'guardian:3331234567', text: 'Are they one person?', options: [{ value: 'same', label: 'One person' }, { value: 'different', label: 'Different people' }], answer: null }
    vi.spyOn(api, 'readImport').mockResolvedValue({ ignored: [], check: result({ questions: [question], ready: false }) })
    const save = vi.spyOn(api, 'saveImport').mockResolvedValue(run)
    const { wrapper, choose, button } = await open()
    await choose()
    expect(button('Add 2 students').attributes('disabled')).toBeDefined()
    await wrapper.findAll('[role=radio]').find((item) => item.text().includes('Different people'))!.trigger('click')
    await flushPromises()
    await button('Add 2 students').trigger('click')
    settleConfirm(true)
    await flushPromises()
    expect(save.mock.lastCall![1].answers).toEqual({ 'guardian:3331234567': 'different' })
    wrapper.unmount()
  })

  it('says why a file is refused', async () => {
    const read = vi.spyOn(api, 'readImport').mockRejectedValue(new ApiError('x', 422, { file: 'There are no rows under the headings.' }))
    const { wrapper, choose } = await open()
    await choose('old.xls')
    expect(read).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Save an older .xls file as .xlsx first')
    await choose()
    expect(wrapper.text()).toContain('There are no rows under the headings.')
    wrapper.unmount()
  })

  it('undoes an import after a question', async () => {
    vi.spyOn(api, 'getImportSetup').mockResolvedValueOnce(setup([run])).mockResolvedValue(setup([{ ...run, undone_at: '2025-10-20T10:00:00+05:00' }]))
    const undo = vi.spyOn(api, 'undoImport').mockResolvedValue()
    const { wrapper, button } = await open()
    await button('Undo').trigger('click')
    expect(confirmState.title).toContain('Undo this import of 2 students')
    settleConfirm(true)
    await flushPromises()
    expect(undo).toHaveBeenCalledWith(7)
    expect(wrapper.text()).toContain('Undone')
    wrapper.unmount()
  })
})
