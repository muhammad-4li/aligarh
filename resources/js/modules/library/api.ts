import { ref } from 'vue'
import { http, listQuery } from '@/lib/http'
import type { ApiResource, ListParams, Paginated } from '@/types/api'
import type { Book, BookInput } from './types'

/** Copies of every book together, from the last list request. */
export const totalCopies = ref<number | null>(null)

/** Authors and publishers in use, from the last list request. */
export const bookAuthors = ref<string[]>([])
export const bookPublishers = ref<string[]>([])

export async function listBooks(params: ListParams): Promise<Paginated<Book>> {
  const { data } = await http.get<Paginated<Book> & { copies: number; authors: string[]; publishers: string[] }>('/books', { params: listQuery({ ...params }) })
  totalCopies.value = data.copies
  bookAuthors.value = data.authors
  bookPublishers.value = data.publishers
  return data
}

export async function saveBook(id: number | null, payload: BookInput): Promise<Book> {
  const { data } = id ? await http.put<ApiResource<Book>>(`/books/${id}`, payload) : await http.post<ApiResource<Book>>('/books', payload)
  return data.data
}
