export interface ServerTable {
  refresh: (preservePage?: boolean) => Promise<void>
}

export interface TableSort {
  fieldName?: string
  order?: 'asc' | 'desc' | ''
}

export interface TableFetchParams {
  page: number
  sort: TableSort
}

export interface TableColumn {
  key: string
  label?: string
  thClass?: string
  tdClass?: string
  placeholderClass?: string
  sortable: boolean
  mobile?: 'title' | 'subtitle' | 'trailing' | 'trailing-sub' | 'badge' | 'actions'
}

interface PaginationMeta {
  current_page: number
  last_page: number
  total: number
}

export function formatTableDate(value: string | null, empty = '-'): string {
  if (!value) return empty
  const localValue = /^\d{4}-\d{2}-\d{2}$/.test(value) ? `${value}T00:00:00` : value
  const date = new Date(localValue)
  return Number.isNaN(date.getTime())
    ? value
    : new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

export function orderParams(sort: TableSort): Record<string, string> {
  return sort.fieldName
    ? { orderByField: sort.fieldName, orderBy: sort.order || 'desc' }
    : {}
}

export function tablePagination(meta: PaginationMeta, count: number, limit: number) {
  return {
    currentPage: meta.current_page,
    totalPages: meta.last_page,
    totalCount: meta.total,
    count,
    limit,
  }
}
