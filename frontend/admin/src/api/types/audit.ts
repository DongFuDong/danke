export interface AuditPaginationMeta {
  page: number;
  page_size: number;
  total: number;
  total_pages: number;
}

export interface AuditOverviewSummaryCardMap {
  log_total: number;
  exception_total: number;
  critical_total: number;
  warning_total: number;
}

export interface AuditCategorySummaryItem {
  code: string;
  label: string;
  count: number;
}

export interface AuditOverviewResponse {
  summary_cards: AuditOverviewSummaryCardMap;
  category_summary: AuditCategorySummaryItem[];
  level_summary: Record<string, number>;
  status_summary: Record<string, number>;
  scope?: Record<string, unknown>;
  filters?: Record<string, unknown>;
  generated_at?: string;
}

export interface AuditLogItem {
  id: string;
  category: string;
  category_label: string;
  module: string;
  module_label: string;
  level: string;
  status: string;
  title: string;
  summary?: string | null;
  operator_type?: string | null;
  operator_id?: number | null;
  operator_name?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  order_no?: string | null;
  object_type?: string | null;
  object_id?: string | null;
  before_snapshot?: Record<string, unknown> | null;
  after_snapshot?: Record<string, unknown> | null;
  payload?: Record<string, unknown> | null;
  occurred_at?: string | null;
}

export interface AuditLogListResponse {
  items: AuditLogItem[];
  meta: AuditPaginationMeta;
  filters?: Record<string, unknown>;
}

export interface AuditExceptionItem {
  id: string;
  module: string;
  module_label: string;
  level: string;
  status: string;
  title: string;
  summary?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  order_no?: string | null;
  occurred_at?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface AuditExceptionListResponse {
  items: AuditExceptionItem[];
  meta: {
    total: number;
  };
  filters?: Record<string, unknown>;
}

export interface AuditFilters {
  category?: string;
  module?: string;
  level?: string;
  status?: string;
  franchisee_id?: number | string;
  store_id?: number | string;
  keyword?: string;
  order_no?: string;
  operator_keyword?: string;
  date_from?: string;
  date_to?: string;
  page?: number;
  page_size?: number;
}
