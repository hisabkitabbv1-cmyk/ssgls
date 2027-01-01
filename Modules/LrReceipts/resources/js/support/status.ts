export type TransportStatusTone = 'green' | 'yellow' | 'red' | 'blue' | 'purple' | 'gray'

export type TransportStatusKind = 'operation' | 'pod' | 'billing' | 'transporter' | 'tracking' | 'neutral'

const TONES: Record<Exclude<TransportStatusKind, 'neutral'>, Record<string, TransportStatusTone>> = {
  operation: {
    BOOKED: 'gray',
    PLANNED: 'gray',
    ASSIGNED: 'blue',
    DISPATCHED: 'blue',
    IN_TRANSIT: 'purple',
    AWAITING_TRANSFER: 'yellow',
    DELIVERED: 'green',
    SETTLED: 'green',
    COMPLETED: 'green',
    UNDELIVERED: 'red',
    RETURNED: 'red',
    CANCELLED: 'red',
  },
  pod: {
    MISSING: 'yellow',
    PENDING: 'blue',
    PENDING_APPROVAL: 'blue',
    APPROVED: 'green',
    REJECTED: 'red',
  },
  billing: {
    UNBILLED: 'gray',
    DUE: 'yellow',
    PARTIALLY_PAID: 'purple',
    PAID: 'green',
    OVERDUE: 'red',
  },
  transporter: {
    NO_LORRY_RECEIPT: 'yellow',
    DUE: 'yellow',
    PARTIALLY_PAID: 'purple',
    PAID: 'green',
  },
  tracking: {
    UNTRACKED: 'gray',
    WAITING: 'blue',
    LIVE: 'green',
    DELAYED: 'yellow',
    STALE: 'yellow',
    OFFLINE: 'red',
  },
}

export function transportStatusTone(
  kind: TransportStatusKind,
  status: string,
  overdue = false,
): TransportStatusTone {
  if (kind === 'billing' && overdue) return 'red'
  if (kind === 'neutral') return 'gray'
  return TONES[kind][status] ?? 'gray'
}

export function formatTransportStatus(status: string): string {
  return status.replaceAll('_', ' ')
}
