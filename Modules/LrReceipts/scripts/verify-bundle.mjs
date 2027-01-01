import { readFileSync, readdirSync } from 'node:fs'

const bundle = readFileSync(new URL('../dist/init.js', import.meta.url), 'utf8')
const javascriptAssets = readdirSync(new URL('../dist', import.meta.url)).filter(file => file.endsWith('.js'))
if (javascriptAssets.length !== 1 || javascriptAssets[0] !== 'init.js') {
  throw new Error(`Unregistered JavaScript chunks would 404 through the module asset controller: ${javascriptAssets.join(', ')}`)
}
if (/from\s*[\"']\.\//.test(bundle)) {
  throw new Error('The module entry contains a relative JavaScript import that requires another asset.')
}
const bareVueImports = bundle.match(/(?:from\s*|import\s*)["']vue["']/g) ?? []
if (bareVueImports.length > 0) {
  throw new Error('The module bundle contains unresolved bare Vue imports.')
}

if (/\bprocess\s*\./.test(bundle)) {
  throw new Error('The module bundle contains Node process references.')
}

const unresolvedFlags = ['__INTLIFY_PROD_DEVTOOLS__', '__INTLIFY_DROP_MESSAGE_COMPILER__', '__VUE_I18N_FULL_INSTALL__', '__VUE_I18N_LEGACY_API__'].filter((flag) => bundle.includes(flag))
if (unresolvedFlags.length > 0) {
  throw new Error(`The module bundle contains unresolved Vue I18n flags: ${unresolvedFlags.join(', ')}`)
}

const requiredMarkers = [
  '/api/v1/lr-receipts',
  'Trips',
  'Trip Board',
  'Trip Detail',
  'POD Center',
  'Every LR in Sight. Every Action on Time.',
  'This Month',
  'Settled',
  'NO_LORRY_RECEIPT',
  'Back to Trip Board',
  'addMessages',
]
for (const marker of requiredMarkers) {
  if (! bundle.includes(marker)) {
    throw new Error(`The module bundle is missing: ${marker}`)
  }
}

const nodeProcess = globalThis.process
globalThis.process = undefined
globalThis.window = {
  __invoiceshelf_vue: new Proxy({}, { get: (_target, property) => property === 'defineComponent' ? component => component : () => {} }),
  InvoiceShelf: { booting: () => {} },
}
try {
  await import(new URL('../dist/init.js', import.meta.url))
} finally {
  globalThis.process = nodeProcess
  delete globalThis.window
}

console.log(`Verified LR Receipts bundle (${bundle.length} bytes, no unresolved browser imports or globals).`)
