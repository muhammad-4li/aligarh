import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { Book, BookInput } from './types'

/** Copies of every book together, from the last list request. */
export const totalCopies = ref<number | null>(null)

export async function listBooks(params: ListParams): Promise<Paginated<Book>> {
  const { data } = await http.get<Paginated<Book> & { copies: number }>('/books', { params: listQuery({ ...params }) })
  totalCopies.value = data.copies
  return data
}

export async function saveBook(id: number | null, payload: BookInput): Promise<Book> {
  const { data } = id ? await http.put<ApiResource<Book>>(`/books/${id}`, payload) : await http.post<ApiResource<Book>>('/books', payload)
  return data.data
}
