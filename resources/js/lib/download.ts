import fileDownload from 'js-file-download'
import { http } from './http'

/** Fetch a file (PDF, Excel) through the API client and save it, keeping the server's file name. */
export async function download(url: string, fallbackName: string, params?: Record<string, unknown>): Promise<void> {
  const response = await http.get<Blob>(url, { params, responseType: 'blob' })
  const disposition = String(response.headers['content-disposition'] ?? '')
  const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition)
  const name = match?.[1] ? decodeURIComponent(match[1]) : fallbackName

  fileDownload(response.data, name)
}
