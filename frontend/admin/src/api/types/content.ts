export interface ContentCatalogOption {
  code: string;
  label: string;
}

export interface ContentCatalog {
  content_types: ContentCatalogOption[];
  placement_codes: ContentCatalogOption[];
  statuses: ContentCatalogOption[];
  display_scope_types: ContentCatalogOption[];
}

export interface ContentListFilter {
  page?: number;
  page_size?: number;
  keyword?: string;
  content_type?: string;
  placement_code?: string;
  status?: string;
  display_scope_type?: string;
}

export interface ContentPaginationMeta {
  current_page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
}

export interface ContentItemSummary {
  id: number;
  content_type: string;
  content_type_text: string;
  placement_code: string;
  placement_label: string;
  title: string;
  slug?: string | null;
  summary?: string | null;
  cover_image_url?: string | null;
  link_url?: string | null;
  link_label?: string | null;
  status: string;
  status_text: string;
  sort_order: number;
  display_scope_type: string;
  display_scope_type_text: string;
  display_scope_store_ids: number[];
  tags: string[];
  payload: Record<string, unknown>;
  publish_at?: string | null;
  offline_at?: string | null;
  created_by?: number | null;
  updated_by?: number | null;
  published_by?: number | null;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface ContentItemDetail extends ContentItemSummary {
  body?: string | null;
}

export interface ContentOperationLogRecord {
  id: number;
  content_item_id: number;
  action: string;
  action_text: string;
  before_status?: string | null;
  before_status_text?: string | null;
  after_status?: string | null;
  after_status_text?: string | null;
  operator_id?: number | null;
  operator_name?: string | null;
  operator_role?: string | null;
  remark?: string | null;
  before_payload?: Record<string, unknown> | null;
  after_payload?: Record<string, unknown> | null;
  occurred_at?: string | null;
}

export interface ContentCenterOverviewResponse {
  summary: {
    total_items: number;
    published_count: number;
    scheduled_count: number;
    offline_count: number;
    recent_publish_count: number;
  };
  summary_by_status: Array<{ code: string; label: string; count: number }>;
  summary_by_type: Array<{ code: string; label: string; count: number }>;
  catalog: ContentCatalog;
  generated_at: string;
}

export interface ContentListResponse {
  items: ContentItemSummary[];
  meta: ContentPaginationMeta;
  catalog: ContentCatalog;
}

export interface ContentDetailResponse {
  item: ContentItemDetail;
  operation_logs: ContentOperationLogRecord[];
}

export interface ContentUpsertPayload {
  content_type: string;
  placement_code: string;
  title: string;
  slug?: string | null;
  summary?: string | null;
  cover_image_url?: string | null;
  link_url?: string | null;
  link_label?: string | null;
  body?: string | null;
  sort_order?: number;
  display_scope_type?: string;
  display_scope_store_ids?: number[];
  tags?: string[];
  payload?: Record<string, unknown>;
  publish_at?: string | null;
  offline_at?: string | null;
}

export interface ContentPublishPayload {
  mode: 'publish' | 'offline';
  publish_at?: string | null;
  offline_at?: string | null;
  remark?: string | null;
}
