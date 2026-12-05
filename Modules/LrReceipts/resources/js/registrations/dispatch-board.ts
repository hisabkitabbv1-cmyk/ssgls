import type { InvoiceShelfExtensionApi } from '@invoiceshelf/modules/frontend'
import { board } from '@/api/lr-dispatch'
import LrDispatchBoardPage from '@/pages/LrDispatchBoardPage.vue'
import { injectedPage } from '@/support/page'

/**
 * HisabKitab feature — the LR dispatch board as a module page.
 *
 * The menu entry already points at `/admin/modules/lr-receipts/dispatch-board`
 * (Registry::registerMenu); this registration is what makes that path exist.
 * The board is read-only and needs only the module's own view ability.
 */
export function registerDispatchBoard(extensions: InvoiceShelfExtensionApi): void {
  extensions.registerPage({
    id: 'dispatch-board',
    module: 'lr-receipts',
    path: 'dispatch-board',
    component: injectedPage(extensions, LrDispatchBoardPage),
    meta: {
      ability: 'lr-receipts:view-dispatch-board',
      title: 'lr_dispatch.title',
    },
  })
}
