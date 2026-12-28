import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import * as api from '@/modules/performance/api'
import PerformanceForm from '../components/settings/PerformanceForm.vue'

const rules = () => ({
  student_weights: { exams: 50, quizzes: 20, attendance: 15, reviews: 15 }, subject_weights: { exams: 70, quizzes: 30 }, teacher_weights: { appraisal: 40, attendance: 25, results: 25, records: 10 }, employee_weights: { appraisal: 50, attendance: 50 },
  bands: { excellent: 85, good: 70, satisfactory: 55 }, subjects: { strong: 75, weak: 50, below_class: 15, drop: 15 }, attendance: { good: 95, low: 80 }, pass_mark: 40,
})
const save = (wrapper: ReturnType<typeof mount>) => wrapper.findAll('button').find((item) => item.text().includes('Save rules'))

describe('Performance settings', () => {
  it('saves only when the shares add up to 100', async () => {
    vi.spyOn(api, 'getPerformanceRules').mockResolvedValue(rules())
    const send = vi.spyOn(api, 'savePerformanceRules').mockImplementation(async (input) => ({ ...input, pass_mark: 40 }))
    const wrapper = mount(PerformanceForm, { props: { canSave: true } })
    await flushPromises()
    expect(save(wrapper)!.attributes('disabled')).toBeDefined()

    const inputs = wrapper.findAll('input')
    await inputs[0]!.setValue('60')
    expect(wrapper.text()).toContain('Adds up to 110. It must be 100.')
    expect(wrapper.emitted('dirty')!.at(-1)).toEqual([true])
    expect(save(wrapper)!.attributes('disabled')).toBeDefined()

    await inputs[1]!.setValue('10')
    await save(wrapper)!.trigger('click')
    await flushPromises()
    expect(send.mock.calls[0]![0].student_weights).toEqual({ exams: 60, quizzes: 10, attendance: 15, reviews: 15 })
    expect(send.mock.calls[0]![0]).not.toHaveProperty('pass_mark')
    expect(wrapper.emitted('dirty')!.at(-1)).toEqual([false])
  })

  it('is read-only without the permission', async () => {
    vi.spyOn(api, 'getPerformanceRules').mockResolvedValue(rules())
    const wrapper = mount(PerformanceForm, { props: { canSave: false } })
    await flushPromises()
    expect(save(wrapper)).toBeUndefined()
    expect(wrapper.find('fieldset').attributes('disabled')).toBeDefined()
  })
})
