import { http } from '@/api/http';

export interface ThirdPartyPlatformFilter {
  channel_type?: string;
  store_id?: number | string;
  binding_status?: string;
  keyword?: string;
  successful?: boolean | string;
  action_type?: string;
  page?: number;
  page_size?: number;
}

export interface ThirdPartyPlatformSummaryCards {
  channel_total: number;
  authorized_channel_total: number;
  store_mapping_total: number;
  product_mapping_total: number;
  writeoff_total: number;
  writeoff_success_total: number;
  writeoff_failed_total: number;
  exception_total: number;
  writeoff_amount: string;
}

export interface ThirdPartyAuthorizationItem {
  channel: string;
  channel_label: string;
  authorization_status: string;
  authorization_status_text: string;
  token_status: string;
  token_status_text: string;
  token_expires_at?: string | null;
  binding_store_count: number;
  active_binding_count: number;
  binding_statuses: string[];
  mapped_product_count: number;
  recent_writeoff_count: number;
  recent_success_count: number;
  recent_failed_count: number;
  updated_at?: string | null;
  last_error_message?: string | null;
  latest_log_at?: string | null;
  latest_binding_at?: string | null;
  available_actions: string[];
}

export interface ThirdPartyStoreMappingItem {
  id: number;
  store_id: number;
  store_name?: string | null;
  franchisee_name?: string | null;
  channel: string;
  channel_label: string;
  business_type: string;
  binding_status: string;
  binding_status_text: string;
  external_store_id?: string | null;
  external_shop_id?: string | null;
  external_org_id?: string | null;
  token_status: string;
  token_status_text: string;
  token_expires_at?: string | null;
  payload_digest: {
    has_token: boolean;
    payload_keys: string[];
  };
  bound_at?: string | null;
  updated_at?: string | null;
}

export interface ThirdPartyProductMappingItem {
  id: number;
  template_no: string;
  template_name: string;
  benefit_type: string;
  status: string;
  channel_type: string;
  channel_label: string;
  external_product_id: string;
  external_sku_id: string;
  mapped_store_ids: number[];
  mapped_store_names: string[];
  mapped_goods_codes: string[];
  settlement_mode: string;
  valid_from?: string | null;
  valid_until?: string | null;
  updated_at?: string | null;
}

export interface ThirdPartyWriteoffLogItem {
  id: number;
  log_no: string;
  channel_type: string;
  channel_label: string;
  action_type: string;
  action_type_text: string;
  request_no: string;
  voucher_code: string;
  verify_id?: string | null;
  user_id: number;
  store_id: number;
  store_name?: string | null;
  successful: boolean;
  status: string;
  result_text: string;
  message?: string | null;
  raw_request?: Record<string, unknown>;
  raw_response?: Record<string, unknown>;
  occurred_at?: string | null;
  created_at?: string | null;
  exception_category: string;
  exception_category_text: string;
  exception_severity: string;
  logid?: string | null;
}

export interface ThirdPartyExceptionItem {
  category_code: string;
  category_text: string;
  severity: string;
  channel: string;
  channel_label: string;
  count: number;
  sample_log_no?: string | null;
  sample_request_no?: string | null;
  sample_message?: string | null;
  suggested_action: string;
  latest_occurred_at?: string | null;
}

export interface ThirdPartyOverviewResponse {
  summary_cards: ThirdPartyPlatformSummaryCards;
  channel_cards: ThirdPartyAuthorizationItem[];
  recent_failures: ThirdPartyWriteoffLogItem[];
  reconciliation_summary: {
    writeoff_amount: string;
    note: string;
  };
  action_notes: string[];
  filters: ThirdPartyPlatformFilter;
  checked_at?: string | null;
}

export interface ThirdPartyListResponse<T> {
  items: T[];
  total?: number;
  filters?: ThirdPartyPlatformFilter;
}

export interface ThirdPartyWriteoffLogResponse {
  items: ThirdPartyWriteoffLogItem[];
  meta: {
    current_page: number;
    page_size: number;
    total: number;
    total_pages: number;
  };
  filters?: ThirdPartyPlatformFilter;
}

export interface ThirdPartyExceptionResponse extends ThirdPartyListResponse<ThirdPartyExceptionItem> {
  checked_at?: string | null;
}

export interface ThirdPartyActionResponse {
  channel?: string;
  channel_label?: string;
  action: string;
  status: string;
  message: string;
  triggered_at?: string | null;
  summary?: Record<string, unknown>;
  exceptions?: ThirdPartyExceptionItem[];
  authorization?: ThirdPartyAuthorizationItem | null;
  payload_preview?: Record<string, unknown>;
  next_step?: string;
}

function channelPath(channel: string, action: 'refresh-token' | 'revalidate-mappings') {
  return `/third-party-platforms/${encodeURIComponent(channel)}/${action}`;
}

export const adminThirdPartyPlatformApi = {
  overview(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyOverviewResponse>('/third-party-platforms/overview', { params });
  },

  authorizations(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyListResponse<ThirdPartyAuthorizationItem>>('/third-party-platforms/authorizations', { params });
  },

  storeMappings(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyListResponse<ThirdPartyStoreMappingItem>>('/third-party-platforms/store-mappings', { params });
  },

  productMappings(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyListResponse<ThirdPartyProductMappingItem>>('/third-party-platforms/product-mappings', { params });
  },

  writeoffLogs(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyWriteoffLogResponse>('/third-party-platforms/writeoff-logs', { params });
  },

  exceptions(params: ThirdPartyPlatformFilter = {}) {
    return http.get<ThirdPartyExceptionResponse>('/third-party-platforms/exceptions', { params });
  },

  refreshToken(channel: string) {
    return http.post<ThirdPartyActionResponse>(channelPath(channel, 'refresh-token'));
  },

  revalidateMappings(channel: string) {
    return http.post<ThirdPartyActionResponse>(channelPath(channel, 'revalidate-mappings'));
  },

  retryWriteoff(logNo: string) {
    return http.post<ThirdPartyActionResponse>(`/third-party-platforms/writeoff-logs/${encodeURIComponent(logNo)}/retry`);
  },
};

export default adminThirdPartyPlatformApi;
