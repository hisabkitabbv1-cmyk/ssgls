import '../css/module.css'
import { messages } from './messages'
import { registerDispatchBoard } from './registrations/dispatch-board'

/**
 * Everything the module contributes to the host, one slice per line.
 *
 * HisabKitab feature — the LR dispatch board is the module's first page; the
 * receipt form screens follow later (see MODULE-MIGRATION-TASKS.md Phase 5).
 */
window.InvoiceShelf.booting((_app, _router, extensions) => {
  extensions.addMessages({ en: messages })
  registerDispatchBoard(extensions)
})
