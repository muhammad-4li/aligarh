import { AxiosError, AxiosHeaders } from 'axios'
import { describe, expect, it } from 'vitest'
import { toApiError } from '../errors'
import { listQuery } from '../http'

function axiosError(status: number, data: unknown): AxiosError {
  const config = { headers: new AxiosHeaders() }
  return new AxiosError('Request failed', 'ERR', config, null, { status, data, statusText: '', headers: {}, config })
}

describe('listQuery', () => {
  it('builds the query string ListQuery expects', () => {
    expect(
      listQuery({ search: 'ali', sort: '-name', page: 2, per_page: 25, filter: { class_id: [1, 2], gender: 'Male', empty: '', none: null } }),
    ).toEqual({ search: 'ali', sort: '-name', page: 2, per_page: 25, 'filter[class_id]': '1,2', 'filter[gender]': 'Male' })
  })

  it('leaves out empty values', () => {
    expect(listQuery({ search: '', sort: undefined, filter: {} })).toEqual({})
  })
})

describe('toApiError', () => {
  it('keeps the first message of each field from a 422', () => {
    const error = toApiError(axiosError(422, { message: 'Bad', errors: { login: ['Wrong login.', 'Second'], 'items.0.amount': ['Too big.'] } }))
    expect(error.isValidation).toBe(true)
    expect(error.fields).toEqual({ login: 'Wrong login.', 'items.0.amount': 'Too big.' })
  })

  it('uses plain words for server errors and lost connections', () => {
    expect(toApiError(axiosError(500, { message: 'SQLSTATE[42S22] ...' })).message).toMatch(/went wrong on the server/)
    expect(toApiError(axiosError(403, {})).message).toMatch(/permission/)
    expect(toApiError(new AxiosError('Network Error')).message).toMatch(/internet connection/)
  })
})
