import { computed, ref } from 'vue'
import type { AxiosInstance } from 'axios'
import { AI_API } from '@/api'
import type { AiChatMessage, AiConversationSummary } from '@/types/ai'

export function useAiChat(client: AxiosInstance, notify: (type: 'error' | 'success', message: string) => void) {
  const currentConversationId = ref<number | null>(null)
  const messages = ref<AiChatMessage[]>([])
  const conversations = ref<AiConversationSummary[]>([])
  const isLoadingConversations = ref(false)
  const isLoadingConversation = ref(false)
  const isSending = ref(false)
  const streamingMessageId = ref<number | null>(null)
  const statusMessage = ref('Thinking…')
  const lastError = ref<string | null>(null)
  const hasActiveConversation = computed(() => currentConversationId.value !== null)
  let activeAbortController: AbortController | null = null

  function stopStreaming(): void {
    activeAbortController?.abort()
    activeAbortController = null
    streamingMessageId.value = null
    isSending.value = false
    statusMessage.value = 'Thinking…'
  }

  function reset(): void {
    stopStreaming()
    currentConversationId.value = null
    messages.value = []
    conversations.value = []
    isLoadingConversations.value = false
    isLoadingConversation.value = false
    lastError.value = null
  }

  function newConversation(): void {
    stopStreaming()
    currentConversationId.value = null
    messages.value = []
    lastError.value = null
  }

  async function refreshConversations(): Promise<void> {
    isLoadingConversations.value = true
    try {
      const { data } = await client.get<{ conversations: AiConversationSummary[] }>(AI_API.conversations)
      conversations.value = data.conversations
    } catch {
      // Conversation history is supplementary; the chat remains usable offline from it.
    } finally {
      isLoadingConversations.value = false
    }
  }

  async function loadConversation(id: number): Promise<void> {
    stopStreaming()
    isLoadingConversation.value = true
    lastError.value = null
    try {
      const { data } = await client.get<{ conversation: AiConversationSummary; messages: AiChatMessage[] }>(AI_API.conversation(id))
      currentConversationId.value = data.conversation.id
      messages.value = data.messages
    } catch (error: unknown) {
      const message = errorMessage(error, 'Unable to load this conversation.')
      lastError.value = message
      notify('error', message)
    } finally {
      isLoadingConversation.value = false
    }
  }

  async function sendMessage(text: string): Promise<void> {
    const content = text.trim()
    if (!content || isSending.value) return

    lastError.value = null
    isSending.value = true
    streamingMessageId.value = null
    statusMessage.value = 'Thinking…'

    const optimistic: AiChatMessage = {
      id: -Date.now(),
      role: 'user',
      content,
      created_at: new Date().toISOString(),
    }
    messages.value.push(optimistic)

    const controller = new AbortController()
    activeAbortController = controller
    let serverConfirmedConversation = false

    const appendDelta = (chunk: string): void => {
      if (!chunk) return
      if (streamingMessageId.value === null) {
        const placeholderId = -Date.now() - 1
        streamingMessageId.value = placeholderId
        messages.value.push({
          id: placeholderId,
          role: 'assistant',
          content: chunk,
          created_at: new Date().toISOString(),
        })
        return
      }
      const target = messages.value.find((item) => item.id === streamingMessageId.value)
      if (target) target.content = `${target.content ?? ''}${chunk}`
    }

    const commitFinalMessage = (conversation: AiConversationSummary, message: AiChatMessage): void => {
      currentConversationId.value = conversation.id
      if (streamingMessageId.value !== null) {
        const idx = messages.value.findIndex((item) => item.id === streamingMessageId.value)
        if (idx !== -1) messages.value.splice(idx, 1, message)
        else messages.value.push(message)
      } else {
        messages.value.push(message)
      }
      streamingMessageId.value = null
      void refreshConversations()
    }

    try {
      await streamChatPost(
        client,
        { conversation_id: currentConversationId.value, message: content },
        controller.signal,
        (event, payload) => {
          if (event === 'conversation' && isConversationPayload(payload)) {
            serverConfirmedConversation = true
            currentConversationId.value = payload.conversation.id
            return
          }
          if (event === 'status' && typeof payload?.message === 'string') {
            statusMessage.value = payload.message
            return
          }
          if (event === 'delta' && typeof payload?.content === 'string') {
            appendDelta(payload.content)
            return
          }
          if (event === 'done' && isDonePayload(payload)) {
            commitFinalMessage(payload.conversation, payload.message)
            return
          }
          if (event === 'error') {
            const msg = typeof payload?.message === 'string' ? payload.message : 'The assistant could not respond. Please try again.'
            throw new Error(msg)
          }
        },
      )
    } catch (error: unknown) {
      if (error instanceof DOMException && error.name === 'AbortError') {
        streamingMessageId.value = null
        return
      }
      if (!serverConfirmedConversation && streamingMessageId.value === null) {
        messages.value = messages.value.filter((message) => message.id !== optimistic.id)
      }
      if (streamingMessageId.value !== null) {
        const streamed = messages.value.find((item) => item.id === streamingMessageId.value)
        if (!streamed?.content) {
          messages.value = messages.value.filter((item) => item.id !== streamingMessageId.value)
        }
      }
      streamingMessageId.value = null
      lastError.value = errorMessage(error, 'The assistant could not respond. Please try again.')
    } finally {
      if (activeAbortController === controller) activeAbortController = null
      streamingMessageId.value = null
      isSending.value = false
      statusMessage.value = 'Thinking…'
    }
  }

  async function renameConversation(id: number, title: string): Promise<void> {
    const nextTitle = title.trim()
    if (!nextTitle) return
    try {
      await client.patch(AI_API.conversation(id), { title: nextTitle })
      const conversation = conversations.value.find((item) => item.id === id)
      if (conversation) conversation.title = nextTitle
    } catch (error: unknown) {
      notify('error', errorMessage(error, 'Unable to rename this conversation.'))
    }
  }

  async function deleteConversation(id: number): Promise<void> {
    try {
      await client.delete(AI_API.conversation(id))
      conversations.value = conversations.value.filter((item) => item.id !== id)
      if (currentConversationId.value === id) newConversation()
    } catch (error: unknown) {
      notify('error', errorMessage(error, 'Unable to delete this conversation.'))
    }
  }

  return {
    currentConversationId, messages, conversations, isLoadingConversations, isLoadingConversation,
    isSending, streamingMessageId, statusMessage, lastError, hasActiveConversation,
    stopStreaming, reset, newConversation, refreshConversations,
    loadConversation, sendMessage, renameConversation, deleteConversation,
  }
}

interface SsePayload {
  conversation?: AiConversationSummary
  message?: unknown
  content?: unknown
}

function isConversationPayload(payload: SsePayload | null): payload is { conversation: AiConversationSummary } {
  return Boolean(payload && typeof payload.conversation === 'object' && payload.conversation !== null && typeof payload.conversation.id === 'number')
}

function isDonePayload(payload: SsePayload | null): payload is { conversation: AiConversationSummary; message: AiChatMessage } {
  return isConversationPayload(payload) && typeof payload?.message === 'object' && payload.message !== null
}

function readCookie(name: string): string | null {
  const prefix = `${name}=`
  const match = document.cookie.split('; ').find((cookie) => cookie.startsWith(prefix))
  return match ? decodeURIComponent(match.slice(prefix.length)) : null
}

function buildStreamHeaders(client: AxiosInstance): Record<string, string> {
  const headers: Record<string, string> = {
    Accept: 'text/event-stream',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  }

  const companyId = localStorage.getItem('selectedCompany') ?? client.defaults.headers.common?.company
  const authToken = localStorage.getItem('auth.token') ?? client.defaults.headers.common?.Authorization
  const isAdminMode = localStorage.getItem('isAdminMode') === 'true'
  const xsrfToken = readCookie('XSRF-TOKEN')

  if (typeof authToken === 'string' && authToken) headers.Authorization = authToken
  if (typeof companyId === 'string' && companyId && !isAdminMode) headers.company = companyId
  if (xsrfToken) headers['X-XSRF-TOKEN'] = xsrfToken

  return headers
}

async function streamChatPost(
  client: AxiosInstance,
  body: { conversation_id: number | null; message: string },
  signal: AbortSignal,
  onEvent: (event: string, payload: SsePayload | null) => void,
): Promise<void> {
  const baseUrl = (client.defaults.baseURL ?? '').replace(/\/$/, '')
  const authToken = localStorage.getItem('auth.token')

  const response = await fetch(`${baseUrl}${AI_API.chatStream}`, {
    method: 'POST',
    credentials: authToken ? 'omit' : 'same-origin',
    headers: buildStreamHeaders(client),
    body: JSON.stringify(body),
    signal,
  })

  const contentType = response.headers.get('content-type') ?? ''
  if (!response.ok || contentType.includes('application/json')) {
    const json = (await response.json().catch(() => null)) as SsePayload & { message?: unknown } | null
    if (!response.ok) {
      const msg = typeof json?.message === 'string' ? json.message : `Request failed (${response.status})`
      throw new Error(msg)
    }
    if (isDonePayload(json)) onEvent('done', json)
    return
  }

  const reader = response.body?.getReader()
  if (!reader) throw new Error('Streaming response body is unavailable.')

  const decoder = new TextDecoder()
  let buffer = ''

  const dispatchBlock = (rawBlock: string): void => {
    const lines = rawBlock.split(/\r?\n/)
    let eventName = 'message'
    const dataLines: string[] = []

    for (const line of lines) {
      if (line.startsWith('event:')) eventName = line.slice(6).trim()
      else if (line.startsWith('data:')) dataLines.push(line.slice(5).trimStart())
    }

    if (!dataLines.length) return
    const rawData = dataLines.join('\n')
    try {
      onEvent(eventName, JSON.parse(rawData) as SsePayload)
    } catch (error) {
      if (eventName === 'error') throw error
    }
  }

  while (true) {
    const { done, value } = await reader.read()
    if (done) break
    buffer += decoder.decode(value, { stream: true })

    let boundary = buffer.search(/\r?\n\r?\n/)
    while (boundary !== -1) {
      const block = buffer.slice(0, boundary)
      const sepMatch = buffer.slice(boundary).match(/^\r?\n\r?\n/)
      const sepLen = sepMatch ? sepMatch[0].length : 2
      buffer = buffer.slice(boundary + sepLen)
      if (block.trim()) dispatchBlock(block)
      boundary = buffer.search(/\r?\n\r?\n/)
    }
  }

  buffer += decoder.decode()
  if (buffer.trim()) dispatchBlock(buffer)
}

export function errorMessage(error: unknown, fallback: string): string {
  if (typeof error === 'object' && error !== null && 'response' in error) {
    const response = (error as { response?: { data?: { message?: unknown } } }).response
    if (typeof response?.data?.message === 'string') return response.data.message
  }
  return error instanceof Error && error.message ? error.message : fallback
}
