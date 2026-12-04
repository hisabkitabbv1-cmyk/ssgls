// Hisabkitabb v1 — the LR dispatch board's API. Read only.
import { client } from '../client'
import type { LrDispatchColumn } from '@/scripts/types/domain/lr-dispatch'

const BOARD_PATH = '/api/v1/lr-dispatch/board'

export const lrDispatchService = {
  async board(): Promise<LrDispatchColumn[]> {
    const { data } = await client.get<{ data: LrDispatchColumn[] }>(BOARD_PATH)
    return data.data
  },
}
