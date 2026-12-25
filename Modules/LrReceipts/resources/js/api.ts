import type { AxiosInstance } from 'axios'
import type { LrFollowUp, LrWorkspace, LrWorkspaceDetail } from './types/lr-dispatch'
import type { TrackingDevice, TrackingLive } from './types/lr-tracking'

interface ApiResponse<T> { data: T }

export async function lrWorkspace(client: AxiosInstance, period: { from: string, to: string }): Promise<ApiResponse<LrWorkspace>> {
  return (await client.get<ApiResponse<LrWorkspace>>('/api/v1/lr-dispatch/workspace', {
    params: { date_from: period.from || undefined, date_to: period.to || undefined },
  })).data
}

export async function lrWorkspaceDetail(client: AxiosInstance, lrId: number): Promise<ApiResponse<LrWorkspaceDetail>> {
  return (await client.get<ApiResponse<LrWorkspaceDetail>>(`/api/v1/lr-dispatch/lrs/${lrId}`)).data
}

export async function saveLrFollowUp(client: AxiosInstance, lrId: number, followUp: Partial<LrFollowUp> & { resolved?: boolean }): Promise<ApiResponse<LrFollowUp>> {
  return (await client.put<ApiResponse<LrFollowUp>>(`/api/v1/lr-dispatch/lrs/${lrId}/follow-up`, followUp)).data
}

export async function uploadLrPod(client: AxiosInstance, lrId: number, file: File): Promise<ApiResponse<unknown>> {
  const body = new FormData()
  body.append('file', file)
  return (await client.post<ApiResponse<unknown>>(`/api/v1/invoices/${lrId}/pod`, body)).data
}

export async function lrTrackingLive(client: AxiosInstance): Promise<ApiResponse<TrackingLive>> {
  return (await client.get<ApiResponse<TrackingLive>>('/api/v1/lr-tracking/live')).data
}

export async function lrTrackingDevices(client: AxiosInstance): Promise<ApiResponse<TrackingDevice[]>> {
  return (await client.get<ApiResponse<TrackingDevice[]>>('/api/v1/lr-tracking/devices')).data
}

export async function registerLrTrackingDevice(client: AxiosInstance, payload: { label: string, driver_name: string | null, driver_phone: string | null }): Promise<ApiResponse<TrackingDevice>> {
  return (await client.post<ApiResponse<TrackingDevice>>('/api/v1/lr-tracking/devices', payload)).data
}

export async function startLrTracking(client: AxiosInstance, lorryId: number, deviceId: number): Promise<ApiResponse<unknown>> {
  return (await client.post<ApiResponse<unknown>>(`/api/v1/lr-tracking/lorries/${lorryId}/start`, { device_id: deviceId })).data
}

export async function stopLrTracking(client: AxiosInstance, lorryId: number): Promise<ApiResponse<unknown>> {
  return (await client.post<ApiResponse<unknown>>(`/api/v1/lr-tracking/lorries/${lorryId}/stop`)).data
}
