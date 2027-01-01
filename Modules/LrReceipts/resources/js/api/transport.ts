import type { AxiosInstance } from 'axios'
import type { DispatchCard, EligibleLr, PageMeta, TrackingDevice, Trip, TripFinance, TripLorryDetails, TripPayload, TripTracking, Vehicle } from '../types/transport'
import type { ResolvedPeriod } from '../support/period'

const ROOT = '/api/v1/lr-receipts'
interface Response<T> { data: T }
interface Paginated<T> { data: T[], meta: PageMeta }

export const transportApi = {
  async board(client: AxiosInstance, params: Record<string, unknown> = {}): Promise<Paginated<DispatchCard> & { meta: PageMeta & { summary: Record<string, number>, period: { from: string, to: string } | null } }> {
    return (await client.get(`${ROOT}/dispatch/board`, { params })).data
  },
  async eligible(client: AxiosInstance, params: Record<string, unknown>): Promise<Paginated<EligibleLr>> {
    return (await client.get(`${ROOT}/lrs/eligible`, { params })).data
  },
  async vehicles(client: AxiosInstance, search = ''): Promise<Paginated<Vehicle>> {
    return (await client.get(`${ROOT}/vehicles`, { params: { search, active_only: 1 } })).data
  },
  async saveVehicle(client: AxiosInstance, payload: Partial<Vehicle>, id?: number): Promise<Response<Vehicle>> {
    return (await (id ? client.patch(`${ROOT}/vehicles/${id}`, payload) : client.post(`${ROOT}/vehicles`, payload))).data
  },
  async trips(client: AxiosInstance, params: Record<string, unknown> = {}): Promise<Paginated<Trip> & { meta: PageMeta & { period: ResolvedPeriod | null } }> {
    return (await client.get(`${ROOT}/trips`, { params })).data
  },
  async trip(client: AxiosInstance, id: number): Promise<Response<Trip>> {
    return (await client.get(`${ROOT}/trips/${id}`)).data
  },
  async tripLrs(client: AxiosInstance, id: number): Promise<Response<DispatchCard[]>> {
    return (await client.get(`${ROOT}/trips/${id}/lrs`)).data
  },
  async tripFinance(client: AxiosInstance, id: number): Promise<Response<TripFinance>> {
    return (await client.get(`${ROOT}/trips/${id}/hisabkitabb`)).data
  },
  async tripTracking(client: AxiosInstance, id: number): Promise<Response<TripTracking>> {
    return (await client.get(`${ROOT}/trips/${id}/tracking`)).data
  },
  async lorryDetails(client: AxiosInstance, id: number): Promise<Response<TripLorryDetails>> {
    return (await client.get(`${ROOT}/trips/${id}/lorry-details`)).data
  },
  async saveTrip(client: AxiosInstance, payload: TripPayload, id?: number): Promise<Response<Trip>> {
    return (await (id ? client.patch(`${ROOT}/trips/${id}`, payload) : client.post(`${ROOT}/trips`, payload))).data
  },
  async addLrs(client: AxiosInstance, id: number, payload: Pick<TripPayload, 'lr_ids' | 'trip_details'>): Promise<Response<Trip>> {
    return (await client.post(`${ROOT}/trips/${id}/assignments`, payload)).data
  },
  async transition(client: AxiosInstance, id: number, action: 'dispatch' | 'complete' | 'cancel', payload: Record<string, unknown> = {}): Promise<Response<Trip>> {
    return (await client.post(`${ROOT}/trips/${id}/${action}`, payload)).data
  },
  async deliver(client: AxiosInstance, legId: number, payload: Record<string, unknown>): Promise<Response<unknown>> {
    return (await client.post(`${ROOT}/journey-legs/${legId}/delivery`, payload)).data
  },
  async devices(client: AxiosInstance): Promise<Response<TrackingDevice[]>> {
    return (await client.get('/api/v1/lr-tracking/devices')).data
  },
  async registerDevice(client: AxiosInstance, payload: Record<string, unknown>): Promise<Response<TrackingDevice>> {
    return (await client.post('/api/v1/lr-tracking/devices', payload)).data
  },
  async uploadPod(client: AxiosInstance, lrId: number, file: File): Promise<Response<unknown>> {
    const body = new FormData()
    body.append('file', file)
    return (await client.post(`/api/v1/invoices/${lrId}/pod`, body)).data
  },
}
