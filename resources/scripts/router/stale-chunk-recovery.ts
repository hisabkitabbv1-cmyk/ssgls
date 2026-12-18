import type { Router } from 'vue-router'

const RELOAD_KEY_PREFIX = 'invoiceshelf.stale-chunk-reload:'
const DYNAMIC_IMPORT_ERRORS = [
  'Failed to fetch dynamically imported module',
  'Importing a module script failed',
  'error loading dynamically imported module',
]

function isDynamicImportError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : String(error)
  return DYNAMIC_IMPORT_ERRORS.some((part) => message.includes(part))
}

/**
 * A tab opened before a deployment can hold references to hashed chunks which
 * no longer exist. Reload once to obtain the new entrypoint, rather than
 * leaving the user stranded on a login screen or a partially loaded page.
 */
export function installStaleChunkRecovery(router: Router): void {
  if (__INVOICESHELF_CLIENT__) return

  let reloading = false

  function reloadForStaleChunk(): void {
    if (reloading) return

    const key = `${RELOAD_KEY_PREFIX}${window.location.pathname}`
    try {
      if (window.sessionStorage.getItem(key)) return
      window.sessionStorage.setItem(key, Date.now().toString())
    } catch {
      // The in-memory guard still prevents repeated attempts in this tab.
    }

    reloading = true
    window.location.reload()
  }

  window.addEventListener('vite:preloadError', (event) => {
    event.preventDefault()
    reloadForStaleChunk()
  })

  router.onError((error) => {
    if (isDynamicImportError(error)) reloadForStaleChunk()
  })

  router.afterEach(() => {
    try {
      const keys = Array.from({ length: window.sessionStorage.length }, (_, index) =>
        window.sessionStorage.key(index),
      )
      keys.forEach((key) => {
        if (key?.startsWith(RELOAD_KEY_PREFIX)) window.sessionStorage.removeItem(key)
      })
    } catch {
      // Storage can be unavailable in privacy-restricted browser contexts.
    }
  })
}
