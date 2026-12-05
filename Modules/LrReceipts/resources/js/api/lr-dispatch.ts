// HisabKitab feature — the LR dispatch board's API. Read only. Every call goes
// through the host client the page is injected with, so the bearer token and
// the server base URL are the host's own (thin clients included).
import type { AxiosInstance } from 'axios'
import type { LrDispatchColumn } from '@/types/lr-dispatch'

const BOARD_PATH = '/api/v1/lr-dispatch/board'

export async function board(client: AxiosInstance): Promise<LrDispatchColumn[]> {
  const { data } = await client.get<{ data: LrDispatchColumn[] }>(BOARD_PATH)

  return data.data
}
