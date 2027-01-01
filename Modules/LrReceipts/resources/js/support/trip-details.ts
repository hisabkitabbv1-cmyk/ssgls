import type { EligibleLr, TripLrDetail } from '../types/transport'

export function defaultTripDetails(lr: EligibleLr): TripLrDetail {
  return {
    lr_id: lr.id,
    lr_number: lr.number,
    from_name: lr.from || '',
    to_name: lr.to || '',
    no_of_packages: lr.packages === null || lr.packages === undefined ? '' : String(lr.packages),
    actual_weight: lr.actual_weight || '',
    charged_weight: lr.charged_weight || '',
  }
}

export function tripDetailsPayload(lrs: EligibleLr[], details: Record<number, TripLrDetail>): TripLrDetail[] {
  return lrs.map((lr) => ({ ...defaultTripDetails(lr), ...details[lr.id], lr_id: lr.id, lr_number: lr.number }))
}
