import { describe, expect, it } from 'vitest'
import { buildMatrix, ordinal, subjectLoads } from '../lib'
import type { Period } from '../types'

let id = 0
const period = (day: Period['day'], from: string, to: string, subject: string, teacher: string | null = 'Ayesha'): Period => ({
  id: ++id, day, from_time: from, to_time: to, subject: { id: subject.length, name: subject }, teacher: teacher ? { id: 1, name: teacher } : null,
})

describe('timetable grid', () => {
  it('puts the nth period of each day in one column, with the usual time and the break', () => {
    const week = [
      period('Monday', '08:00', '08:40', 'English'), period('Monday', '08:40', '09:20', 'Maths'), period('Monday', '10:00', '10:40', 'Urdu'),
      period('Tuesday', '08:00', '08:40', 'Maths'), period('Tuesday', '08:40', '09:20', 'English'), period('Tuesday', '10:00', '10:40', 'Science'),
      period('Friday', '08:00', '08:30', 'Islamiat'),
    ]
    const matrix = buildMatrix(week)
    expect(matrix.days).toEqual(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'])
    expect(matrix.columns.map((column) => [column.number, column.from, column.to])).toEqual([[1, '08:00', '08:40'], [2, '08:40', '09:20'], [3, '10:00', '10:40']])
    expect(matrix.columns[0]!.breakAfter).toBeNull()
    expect(matrix.columns[1]!.breakAfter).toEqual({ from: '09:20', to: '10:00' })
    expect(matrix.rows.Friday[0]).toMatchObject({ ownTime: true, clash: false })
    expect(matrix.rows.Friday[1]).toBeNull()
    expect(matrix.rows.Monday[0]).toMatchObject({ ownTime: false })
  })

  it('marks two periods at the same time on one day', () => {
    const matrix = buildMatrix([period('Monday', '08:00', '08:40', 'English'), period('Monday', '08:20', '09:00', 'Maths')])
    expect(matrix.clashes).toBe(2)
    expect(matrix.rows.Monday.every((cell) => cell?.clash)).toBe(true)
  })

  it('adds up periods a week by subject and names the teachers', () => {
    const loads = subjectLoads([period('Monday', '08:00', '08:40', 'Maths'), period('Tuesday', '08:00', '08:40', 'Maths', 'Bilal'), period('Monday', '09:00', '09:40', 'Art', null)])
    expect(loads).toEqual([{ subject: 'Maths', teachers: ['Ayesha', 'Bilal'], periods: 2 }, { subject: 'Art', teachers: [], periods: 1 }])
    expect([1, 2, 3, 4, 11, 12, 13, 21, 22].map(ordinal)).toEqual(['1st', '2nd', '3rd', '4th', '11th', '12th', '13th', '21st', '22nd'])
  })
})
