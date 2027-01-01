import type { AxiosInstance } from 'axios'

function responseFilename(header: string | undefined, fallback: string): string {
  const match = header?.match(/filename="?([^";]+)"?/i)
  return match?.[1] || fallback
}

export async function downloadFile(client: AxiosInstance, path: string, fallbackFilename: string): Promise<void> {
  const response = await client.get<Blob>(path, { responseType: 'blob' })
  const url = URL.createObjectURL(response.data)
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = responseFilename(response.headers['content-disposition'], fallbackFilename)
  anchor.style.display = 'none'
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}
