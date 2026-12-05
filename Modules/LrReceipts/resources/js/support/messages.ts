/**
 * Identity helper marking a bundle of module strings.
 *
 * HisabKitab feature — the strings themselves travel through
 * `extensions.addMessages`, which merges them into the host's i18n.
 */
export function defineMessages(bundle: Record<string, Record<string, unknown>>): Record<string, Record<string, unknown>> {
  return bundle
}
