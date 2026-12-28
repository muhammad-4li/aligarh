import { createHead } from '@unhead/vue/client'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import { parseCopied } from '@/components/grid/useEntryGrid'
import { ApiError } from '@/lib/errors'
import * as api from '../api'
import ClassMarksPage from '../pages/ClassMarksPage.vue'
import type { ClassMarksGrid } from '../types'

const sheet = (cells: Record<number, Record<string, string>> = {}): ClassMarksGrid => ({
  exam: { id: 1, name: 'First Term Exam' }, class: { id: 1, name: 'Class 1' },
  subjects: [
    { id: 1, name: 'English', parts: [{ name: 'Marks', marks: 100 }], total_marks: 100 },
    { id: 2, name: 'Mathematics', parts: [{ name: 'Theory', marks: 60 }, { name: 'Oral', marks: 40 }], total_marks: 100 },
  ],
  students: [[1, 'Ali Tariq', 'A'], [3, 'Hamza Hussain', 'B'], [5, 'Bilal Khan', 'B']].map(([id, name, section]) => ({
    id: id as number, name: name as string, gr_no: `GR-${id}`, section: section as string,
    cells: { '1:Marks': '', '2:Theory': '', '2:Oral': '', ...cells[id as number] },
  })),
})

async function open() {
  setActivePinia(createPinia())
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/results', name: 'results', component: { template: '<p />' } }, { path: '/marks', component: ClassMarksPage, props: { examId: 1, classId: 1 } }],
  })
  await router.push('/marks')
  const wrapper = mount(RouterView, { global: { plugins: [router, createHead()] }, attachTo: document.body })
  await flushPromises()
  const cell = (key: string) => wrapper.get<HTMLInputElement>(`[data-cell="${key}"]`)
  const type = async (key: string, text: string) => {
    await cell(key).trigger('focus')
    await cell(key).setValue(text)
    await cell(key).trigger('blur')
  }
  const paste = async (key: string, text: string) => {
    const event = new Event('paste', { bubbles: true, cancelable: true })
    Object.assign(event, { clipboardData: { getData: () => text } })
    cell(key).element.focus()
    cell(key).element.dispatchEvent(event)
    await flushPromises()
  }
  const button = (text: string) => wrapper.findAll('button').find((item) => item.text().includes(text))
  return { wrapper, router, cell, type, paste, button }
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})

describe('Class marks grid', () => {
  it('sends only the changed cells, with what they were', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet({ 1: { '1:Marks': '70' } }))
    const save = vi.spyOn(api, 'saveClassMarksGrid').mockResolvedValue(sheet({ 1: { '1:Marks': '75' }, 3: { '1:Marks': 'A' } }))
    const { wrapper, type, button } = await open()
    expect(wrapper.text()).toContain('Everything is saved')

    await type('1|1:Marks', '75.0')
    await type('3|1:Marks', 'absent')
    // Typed and put back: not a change.
    await type('5|1:Marks', '5')
    await type('5|1:Marks', '')
    expect(wrapper.text()).toContain('2 entries not saved yet')
    await button('Save marks')!.trigger('click')
    await flushPromises()

    expect(save).toHaveBeenCalledWith(1, 1, [
      { row: 1, column: '1:Marks', from: '70', to: '75' },
      { row: 3, column: '1:Marks', from: '', to: 'A' },
    ])
    expect(wrapper.text()).toContain('Everything is saved')
    wrapper.unmount()
    expect(localStorage).toHaveLength(0)
  })

  it('shows mistakes on their cells and does not save them', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet())
    const save = vi.spyOn(api, 'saveClassMarksGrid')
    save.mockClear()
    const { wrapper, type, button } = await open()
    await type('1|2:Theory', '61')
    await type('3|1:Marks', '8o')
    expect(wrapper.text()).toContain('Out of 60')
    expect(wrapper.text()).toContain('Enter every part, or A')
    expect(wrapper.text()).toContain('A number, or A')
    expect(wrapper.text()).toContain('3 entries need correcting')
    await button('Save marks')!.trigger('click')
    await flushPromises()
    expect(save).not.toHaveBeenCalled()
    expect((document.activeElement as HTMLElement).dataset.cell).toBe('1|2:Theory')
    wrapper.unmount()
  })

  it('pastes cells from Excel, says what did not fit, and can undo it', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet())
    const { wrapper, cell, paste, button } = await open()
    await paste('1|1:Marks', '80\t50\t35\r\nAB\t41\t30\r\n')
    expect(['1|1:Marks', '1|2:Theory', '1|2:Oral', '3|1:Marks', '3|2:Theory'].map((key) => cell(key).element.value)).toEqual(['80', '50', '35', 'A', '41'])
    expect(wrapper.text()).toContain('165')

    await button('Undo paste')!.trigger('click')
    expect(cell('1|1:Marks').element.value).toBe('')
    expect(wrapper.text()).toContain('Everything is saved')
    expect(button('Undo paste')).toBeUndefined()
    wrapper.unmount()
  })

  it('moves with Enter and the arrow keys', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet())
    const { wrapper, cell } = await open()
    const at = () => (document.activeElement as HTMLElement).dataset.cell
    cell('1|1:Marks').element.focus()
    for (const [key, to] of [['Enter', '3|1:Marks'], ['ArrowRight', '3|2:Theory'], ['ArrowDown', '5|2:Theory'], ['ArrowDown', '5|2:Theory'], ['ArrowUp', '3|2:Theory'], ['ArrowLeft', '3|1:Marks']] as const) {
      document.activeElement!.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }))
      expect(at()).toBe(to)
    }
    wrapper.unmount()
  })

  it("does not overwrite someone else's mark unseen", async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValueOnce(sheet()).mockResolvedValue(sheet({ 1: { '1:Marks': '70' } }))
    const save = vi.spyOn(api, 'saveClassMarksGrid').mockRejectedValueOnce(new ApiError('Someone else changed one of these entries while you were working.', 409)).mockResolvedValue(sheet({ 1: { '1:Marks': '55' } }))
    const { wrapper, cell, type, button } = await open()
    await type('1|1:Marks', '55')
    await button('Save marks')!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Someone else changed this to 70. Save again to use yours.')
    expect(cell('1|1:Marks').element.value).toBe('55')

    await button('Save marks')!.trigger('click')
    await flushPromises()
    expect(save.mock.lastCall![2]).toEqual([{ row: 1, column: '1:Marks', from: '70', to: '55' }])
    wrapper.unmount()
  })

  it('brings back what was typed and not saved', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet())
    const first = await open()
    await first.type('3|1:Marks', '64')
    first.wrapper.unmount()

    const { wrapper, cell, button } = await open()
    expect(cell('3|1:Marks').element.value).toBe('64')
    expect(wrapper.text()).toContain('Your entries from before are back')
    await button('Throw them away')!.trigger('click')
    expect(cell('3|1:Marks').element.value).toBe('')
    wrapper.unmount()
    expect(localStorage).toHaveLength(0)
  })

  it('shows the message the server gives for a cell', async () => {
    vi.spyOn(api, 'getClassMarksGrid').mockResolvedValue(sheet())
    vi.spyOn(api, 'saveClassMarksGrid').mockRejectedValue(new ApiError('x', 422, { '1|1:Marks': 'The class list changed.' }))
    const { wrapper, type, button } = await open()
    await type('1|1:Marks', '55')
    await button('Save marks')!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('The class list changed.')
    wrapper.unmount()
  })
})

describe('parseCopied', () => {
  it('reads Excel cells, with line breaks and quotes inside them', () => {
    expect(parseCopied('a\tb\r\n"two\nlines"\t"say ""hi"""\r\n')).toEqual([['a', 'b'], ['two\nlines', 'say "hi"']])
    expect(parseCopied('5" pipe\t')).toEqual([['5" pipe', '']])
  })
})
