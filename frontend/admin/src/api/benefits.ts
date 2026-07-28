import { http } from '@/api/http';

export type BenefitTemplateType = 'member_card' | 'time_card' | 'coupon' | 'third_party_coupon';
export type BenefitTemplateStatus = 'draft' | 'active' | 'disabled';

export interface BenefitWindowRange {
  start: string;
  end: string;
}

export interface BenefitRuleWindow {
  mode?: string;
  start_at?: string | null;
  end_at?: string | null;
  weekdays?: number[];
  daily_ranges?: BenefitWindowRange[];
  holiday_policy?: string;
}

export interface ThirdPartyMapping {
  channel_type?: string;
  external_product_id?: string;
  external_sku_id?: string;
  mapped_store_ids?: number[];
  mapped_goods_codes?: string[];
  settlement_mode?: string;
}

export interface BenefitRuleSnapshot {
  coupon_category?: string;
  claim_window?: BenefitRuleWindow;
  reservation_window?: BenefitRuleWindow;
  applicable_store_ids?: number[];
  applicable_room_type_ids?: number[];
  usage_time_ranges?: BenefitWindowRange[];
  claim_channels?: string[];
  writeoff_policy?: Record<string, unknown>;
  third_party_mapping?: ThirdPartyMapping;
  business_type?: string;
  coupon_intro?: string;
  purchase_notice?: string;
  usage_purpose?: string;
  applicable_type?: string;
  sale_amount?: number;
  deduct_minutes?: number;
  distribution_method?: string;
  claim_valid_days?: number | null;
  deposit_free?: boolean;
  disable_weekend?: boolean;
  disable_holiday?: boolean;
}

export interface BenefitValidationIssue {
  code: string;
  level: 'error' | 'warning' | 'info' | string;
  message: string;
}

export interface BenefitValidationResult {
  status: 'pass' | 'failed' | string;
  issues: BenefitValidationIssue[];
  checked_at?: string | null;
  notes?: string[];
}

export interface AdminBenefitTemplateSummary {
  id: number;
  template_no: string;
  benefit_type: BenefitTemplateType;
  name: string;
  status: BenefitTemplateStatus;
  stock_total: number;
  stock_used: number;
  claim_limit_per_user: number;
  valid_from?: string | null;
  valid_until?: string | null;
  legacy_card_id?: number | null;
  legacy_store_name?: string | null;
  rule_snapshot: BenefitRuleSnapshot;
  claim_window?: BenefitRuleWindow | null;
  reservation_window?: BenefitRuleWindow | null;
  applicable_store_ids: number[];
  applicable_room_type_ids: number[];
  third_party_mapping?: ThirdPartyMapping;
  validation: BenefitValidationResult;
  updated_at?: string | null;
}

export interface AdminBenefitBindingStore {
  id: number;
  name: string;
  status: string;
}

export interface AdminBenefitBindingRoomType {
  id: number;
  store_id: number;
  name: string;
  business_type: string;
}

export interface AdminThirdPartyStoreBinding {
  id: number;
  store_id: number;
  channel: string;
  business_type: string;
  binding_status: string;
  external_store_id?: string | null;
  external_shop_id?: string | null;
  external_org_id?: string | null;
  bound_at?: string | null;
  updated_at?: string | null;
}

export interface AdminBenefitUsageLogItem {
  id: number;
  usage_no: string;
  template_id?: number | null;
  template_no?: string | null;
  template_name?: string | null;
  benefit_type?: string | null;
  benefit_no: string;
  member_benefit_id: number;
  user_id: number;
  action_type: string;
  quantity: number;
  before_balance: number;
  after_balance: number;
  source_module: string;
  source_type: string;
  source_id?: string | number | null;
  source_no?: string | null;
  operator_type?: string | null;
  operator_id?: number | null;
  remark?: string | null;
  occurred_at?: string | null;
  created_at?: string | null;
}

export interface AdminBenefitWriteoffLogItem {
  id: number;
  log_no: string;
  template_id?: number | null;
  template_no?: string | null;
  template_name?: string | null;
  channel_type: string;
  action_type: string;
  request_no: string;
  voucher_code: string;
  verify_id?: string | null;
  user_id: number;
  store_id: number;
  store_name?: string | null;
  successful: boolean;
  status: string;
  message?: string | null;
  occurred_at?: string | null;
  created_at?: string | null;
}

export interface AdminBenefitAnomalyItem {
  template_id?: number | null;
  template_no?: string | null;
  template_name?: string | null;
  benefit_type: string;
  level: string;
  code: string;
  message: string;
  source: string;
}

export interface AdminBenefitTemplateDetail extends AdminBenefitTemplateSummary {
  bindings: {
    stores: AdminBenefitBindingStore[];
    room_types: AdminBenefitBindingRoomType[];
    third_party_stores: AdminThirdPartyStoreBinding[];
  };
  usage_logs: AdminBenefitUsageLogItem[];
  writeoff_logs: AdminBenefitWriteoffLogItem[];
}

export interface AdminBenefitTemplatePayload {
  template_no?: string;
  benefit_type: BenefitTemplateType;
  name: string;
  status: BenefitTemplateStatus;
  stock_total?: number;
  stock_used?: number;
  claim_limit_per_user?: number;
  valid_from?: string | null;
  valid_until?: string | null;
  legacy_card_id?: number | null;
  rule_snapshot: BenefitRuleSnapshot;
}

export interface AdminBenefitTemplateListResponse {
  items: AdminBenefitTemplateSummary[];
  total: number;
  filters?: Record<string, unknown>;
  supported_types?: string[];
  supported_statuses?: string[];
  rule_notes?: string[];
}

export interface AdminBenefitOverviewResponse {
  module?: string;
  status?: string;
  message?: string;
  template_summary: {
    total: number;
    active_total: number;
    coupon_total: number;
    stored_value_total: number;
    third_party_total: number;
  };
  usage_summary: {
    total: number;
    writeoff_total: number;
    grant_total: number;
  };
  third_party_summary: {
    total: number;
    success_total: number;
    failed_total: number;
  };
  concept_notes?: string[];
}

export interface AdminBenefitUsageLogResponse {
  items: AdminBenefitUsageLogItem[];
  total: number;
}

export interface AdminBenefitWriteoffLogResponse {
  items: AdminBenefitWriteoffLogItem[];
  total: number;
}

export interface AdminBenefitAnomalyResponse {
  items: AdminBenefitAnomalyItem[];
  total: number;
  checked_at?: string | null;
}

export const adminBenefitApi = {
  overview() {
    return http.get<AdminBenefitOverviewResponse>('/discount-rules/overview');
  },

  list(params: Record<string, unknown> = {}) {
    return http.get<AdminBenefitTemplateListResponse>('/discount-rules', { params });
  },

  detail(templateId: number | string) {
    return http.get<AdminBenefitTemplateDetail>(`/discount-rules/${encodeURIComponent(String(templateId))}`);
  },

  create(payload: AdminBenefitTemplatePayload) {
    return http.post<AdminBenefitTemplateDetail>('/discount-rules', payload);
  },

  update(templateId: number | string, payload: AdminBenefitTemplatePayload) {
    return http.put<AdminBenefitTemplateDetail>(`/discount-rules/${encodeURIComponent(String(templateId))}`, payload);
  },

  usageLogs(params: Record<string, unknown> = {}) {
    return http.get<AdminBenefitUsageLogResponse>('/discount-rules/usage-logs', { params });
  },

  writeoffLogs(params: Record<string, unknown> = {}) {
    return http.get<AdminBenefitWriteoffLogResponse>('/discount-rules/writeoff-logs', { params });
  },

  anomalies(params: Record<string, unknown> = {}) {
    return http.get<AdminBenefitAnomalyResponse>('/discount-rules/anomalies', { params });
  },
};

export default adminBenefitApi;
