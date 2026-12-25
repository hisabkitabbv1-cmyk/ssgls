import { defineComponent, h } from 'vue'
import type { Component } from 'vue'
import type { InvoiceShelfExtensionApi } from '@invoiceshelf/modules/frontend'

export type NotifyType = 'success' | 'error' | 'warning' | 'info'

export type Notify = (type: NotifyType, message: string) => void

/** The module.json slug, which every registered path and route name hangs off. */
export const MODULE = 'lr-receipts'

const ROOT = `/admin/modules/${MODULE}`

/** Where each screen lives. Breadcrumbs and cross-screen links are absolute. */
export const PATHS = {
  dispatchBoard: `${ROOT}/dispatch-board`,
  receipts: '/admin/lr-receipts',
  relatedDocuments: (id: number | string): string => `/admin/modules/lr-receipts/dispatch-board/${id}/related-documents`,
} as const

/**
 * Hand a page the host services it cannot reach on its own.
 *
 * A module bundle runs on the host's Vue instance but not on its Pinia or
 * router injections, so the client, the notifier and the router arrive as
 * props. Route params arrive as attrs, because the host registers module pages
 * with `props: true`.
 *
 * HisabKitab feature — module page wrapper (TasksProjects pattern).
 */
export function injectedPage(extensions: InvoiceShelfExtensionApi, page: Component): Component {
  return defineComponent({
    setup: (_props, { attrs }) => () =>
      h(page, {
        ...attrs,
        client: extensions.client,
        notify: (type: NotifyType, message: string): void => {
          extensions.notify(type, message)
        },
        router: extensions.router,
      }),
  })
}
