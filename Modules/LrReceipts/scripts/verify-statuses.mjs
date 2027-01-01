import assert from 'node:assert/strict'
import { formatTransportStatus, transportStatusTone } from '../resources/js/support/status.ts'

const cases = [
  ['operation', 'BOOKED', false, 'gray'],
  ['operation', 'PLANNED', false, 'gray'],
  ['operation', 'ASSIGNED', false, 'blue'],
  ['operation', 'DISPATCHED', false, 'blue'],
  ['operation', 'IN_TRANSIT', false, 'purple'],
  ['operation', 'AWAITING_TRANSFER', false, 'yellow'],
  ['operation', 'DELIVERED', false, 'green'],
  ['operation', 'SETTLED', false, 'green'],
  ['operation', 'COMPLETED', false, 'green'],
  ['operation', 'UNDELIVERED', false, 'red'],
  ['operation', 'RETURNED', false, 'red'],
  ['operation', 'CANCELLED', false, 'red'],
  ['pod', 'MISSING', false, 'yellow'],
  ['pod', 'PENDING', false, 'blue'],
  ['pod', 'PENDING_APPROVAL', false, 'blue'],
  ['pod', 'APPROVED', false, 'green'],
  ['pod', 'REJECTED', false, 'red'],
  ['billing', 'UNBILLED', false, 'gray'],
  ['billing', 'DUE', false, 'yellow'],
  ['billing', 'DUE', true, 'red'],
  ['billing', 'PARTIALLY_PAID', false, 'purple'],
  ['billing', 'PAID', false, 'green'],
  ['billing', 'OVERDUE', false, 'red'],
  ['transporter', 'NO_LORRY_RECEIPT', false, 'yellow'],
  ['transporter', 'DUE', false, 'yellow'],
  ['transporter', 'PARTIALLY_PAID', false, 'purple'],
  ['transporter', 'PAID', false, 'green'],
  ['tracking', 'UNTRACKED', false, 'gray'],
  ['tracking', 'WAITING', false, 'blue'],
  ['tracking', 'LIVE', false, 'green'],
  ['tracking', 'DELAYED', false, 'yellow'],
  ['tracking', 'STALE', false, 'yellow'],
  ['tracking', 'OFFLINE', false, 'red'],
  ['neutral', 'OWN_FLEET', false, 'gray'],
]

for (const [kind, status, overdue, expected] of cases) {
  assert.equal(transportStatusTone(kind, status, overdue), expected, `${kind} ${status}`)
}

assert.equal(transportStatusTone('operation', 'UNKNOWN'), 'gray')
assert.equal(formatTransportStatus('AWAITING_TRANSFER'), 'AWAITING TRANSFER')
console.log(`Verified ${cases.length} transport status mappings, unknown-state fallback, and label formatting.`)
