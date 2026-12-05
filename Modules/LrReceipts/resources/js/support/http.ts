/**
 * The status of a failed request, read structurally.
 *
 * The module bundle runs on the host's axios instance and never imports axios
 * at runtime, so the error is inspected rather than narrowed with
 * `axios.isAxiosError`. A missing or unparseable response answers null, which
 * callers treat as "some other failure".
 */
export function errorStatus(error: unknown): number | null {
  if (typeof error !== 'object' || error === null) {
    return null
  }

  const status = (error as { response?: { status?: unknown } }).response?.status

  return typeof status === 'number' ? status : null
}

/**
 * The machine-readable `error` key of a failed request.
 */
export function errorCode(error: unknown): string | null {
  if (typeof error !== 'object' || error === null) {
    return null
  }

  const data = (error as { response?: { data?: unknown } }).response?.data

  if (typeof data !== 'object' || data === null) {
    return null
  }

  const code = (data as { error?: unknown }).error

  return typeof code === 'string' && code !== '' ? code : null
}
