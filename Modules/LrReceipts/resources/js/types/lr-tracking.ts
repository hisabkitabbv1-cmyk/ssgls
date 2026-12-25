export type TrackingStatus = 'LIVE' | 'DELAYED' | 'STALE' | 'OFFLINE' | 'WAITING' | 'UNTRACKED'

export interface TrackingPosition {
  id: number
  latitude: number
  longitude: number
  fix_time: string
  server_time: string
  valid: boolean
  speed_kmh: number | null
  course: number | null
  accuracy: number | null
  address: string | null
}

export interface TrackingLr {
  id: number
  number: string
  from: string | null
  to: string | null
}

export interface TrackingTrip {
  id: number
  number: string
  lorry_no: string | null
  driver: string | null
  driver_phone: string | null
  view_url: string
  lrs: TrackingLr[]
  status: TrackingStatus
  position: TrackingPosition | null
  assignment: null | {
    id: number
    started_at: string
    device: { id: number | null, label: string | null }
  }
}

export interface TrackingSummary {
  active: number
  live: number
  delayed: number
  stale: number
  offline: number
  waiting: number
  untracked: number
}

export interface TrackingLive {
  trips: TrackingTrip[]
  summary: TrackingSummary
  capabilities: { manage: boolean }
  refresh_seconds: number
  server_time: string
}

export interface TrackingDevice {
  id: number
  label: string
  driver_name: string | null
  driver_phone: string | null
  status: string
  last_position_at: string | null
  setup?: { server_url: string | null, device_id: string }
}
