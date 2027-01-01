import type { InvoiceShelfExtensionApi } from '@invoiceshelf/modules/frontend'
import DispatchOperationsLayout from '@/pages/DispatchOperationsLayout.vue'
import TripPlannerPage from '@/pages/TripPlannerPage.vue'
import TripDetailPage from '@/pages/TripDetailPage.vue'
import { injectedPage } from '@/support/page'

export function registerDispatchBoard(extensions: InvoiceShelfExtensionApi): void {
  const operationsPage = injectedPage(extensions, DispatchOperationsLayout)
  const workspacePages = [
    { id: 'dispatch-board', path: 'dispatch-board', ability: 'lr-receipts:view-dispatch-board', title: 'Trips' },
    { id: 'trips', path: 'trips', ability: 'lr-receipts:view-dispatch-board', title: 'Trips' },
    { id: 'pod-center', path: 'pod-center', ability: 'lr-receipts:view-dispatch-board', title: 'POD Center' },
  ] as const
  const tripPages = [
    { id: 'trip-create', path: 'trips/create', component: TripPlannerPage, ability: 'lr-receipts:manage-trips', title: 'New Trip' },
    { id: 'trip-edit', path: 'trips/:id/edit', component: TripPlannerPage, ability: 'lr-receipts:manage-trips', title: 'Edit Trip' },
    { id: 'trip-detail', path: 'trips/:id', component: TripDetailPage, ability: 'lr-receipts:view-dispatch-board', title: 'Trip Detail' },
  ] as const

  workspacePages.forEach((page) => extensions.registerPage({
    id: page.id,
    module: 'lr-receipts',
    path: page.path,
    component: operationsPage,
    meta: { ability: page.ability, title: page.title },
  }))
  tripPages.forEach((page) => extensions.registerPage({
    id: page.id,
    module: 'lr-receipts',
    path: page.path,
    component: injectedPage(extensions, page.component),
    meta: { ability: page.ability, title: page.title },
  }))
}
