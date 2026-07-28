import { http } from '@/api/http';

export interface AdminPriceRule {
  id?: number;
  rule_no?: string;
  scope_type: 'store' | 'category' | 'room' | string;
  store_id?: number | null;
  category_id?: number | null;
  room_id?: number | null;
  business_type: string;
  version: number;
  effective_from?: string | null;
  effective_to?: string | null;
  enabled: boolean;
  priority: number;
  meta?: Record<string, unknown> | null;
  updated_at?: string | null;
}

export interface AdminPriceSegment {
  id?: number;
  price_rule_id?: number;
  start_time: string;
  end_time: string;
  duration_seconds?: number;
  hourly_price: string;
  price_per_second_cent?: string;
  deposit_amount?: string;
  minimum_charge_amount?: string;
  minimum_charge_duration_seconds?: number;
  waiver_duration_minutes?: number[];
  sort_order?: number;
  meta?: Record<string, unknown> | null;
}

export interface AdminDepositRule {
  id?: number;
  deposit_amount: string;
  deposit_mode: string;
  waiver_duration_minutes?: number[];
  waiver_package_ids?: number[];
  enabled?: boolean;
}

export interface AdminPackagePrice {
  id?: number;
  plan_name: string;
  duration_minutes: number;
  sale_price: string;
  enabled?: boolean;
  sort_order?: number;
}

export interface AdminSpecialDayPrice {
  id?: number;
  rule_type: 'weekday' | 'month_day' | 'calendar_date' | string;
  rule_value: string;
  override_base_duration_minutes?: number | null;
  override_base_price?: string | null;
  override_over_price?: string | null;
  enabled?: boolean;
}

export interface AdminPriceRuleDetail extends AdminPriceRule {
  segments: AdminPriceSegment[];
  deposit_rules: AdminDepositRule[];
  package_prices: AdminPackagePrice[];
  special_day_prices: AdminSpecialDayPrice[];
  validation?: AdminPriceValidationResult;
}

export interface AdminPriceRulePayload {
  price_rule: AdminPriceRule;
  segments: AdminPriceSegment[];
  deposit_rules?: AdminDepositRule[];
  package_prices?: AdminPackagePrice[];
  special_day_prices?: AdminSpecialDayPrice[];
}

export interface AdminPriceListResponse {
  items: AdminPriceRule[];
  total: number;
  filters?: Record<string, unknown>;
  supported_scopes?: string[];
}

export interface AdminPriceValidationIssue {
  code: string;
  level: 'error' | 'warning' | string;
  message: string;
}

export interface AdminPriceValidationResult {
  status: 'pass' | 'failed' | string;
  issues: AdminPriceValidationIssue[];
  checked_at?: string | null;
}

export interface AdminPricePreviewInput {
  store_id: number;
  category_id?: number | null;
  room_id?: number | null;
  business_type?: string;
  start_at: string;
  duration_minutes: number;
  selected_package_id?: number | null;
}

export interface AdminPricePreviewResponse {
  input: AdminPricePreviewInput;
  result: Record<string, unknown>;
  calculated_at?: string | null;
}

export interface AdminPriceCurrentResponse {
  module?: string;
  surface?: string;
  config_type?: string;
  resolved_at?: string;
  supports_scope_override?: boolean;
  match_count?: number;
  matched_version?: {
    version_no?: string;
    current_status?: string;
    effective_window?: {
      effective_from?: string | null;
      effective_to?: string | null;
    } | null;
    scope?: {
      scope_type?: string;
      store_id?: number | null;
      franchisee_id?: number | null;
      category_id?: number | null;
    } | null;
    payload?: Record<string, unknown> | null;
  } | null;
}

export const adminPriceApi = {
  current(params: Record<string, unknown> = {}) {
    return http.get<AdminPriceCurrentResponse>('/config-center/prices/current', {
      params,
    });
  },

  list(params: Record<string, unknown> = {}) {
    return http.get<AdminPriceListResponse>('/pricing-center/rules', { params });
  },

  detail(ruleId: number | string) {
    return http.get<AdminPriceRuleDetail>(`/pricing-center/rules/${encodeURIComponent(String(ruleId))}`);
  },

  create(payload: AdminPriceRulePayload) {
    return http.post<AdminPriceRuleDetail>('/pricing-center/rules', payload);
  },

  update(ruleId: number | string, payload: AdminPriceRulePayload) {
    return http.put<AdminPriceRuleDetail>(`/pricing-center/rules/${encodeURIComponent(String(ruleId))}`, payload);
  },

  publish(ruleId: number | string) {
    return http.post<AdminPriceRuleDetail>(`/pricing-center/rules/${encodeURIComponent(String(ruleId))}/publish`);
  },

  validate(payload: AdminPriceRulePayload & { ignore_rule_id?: number }) {
    return http.post<AdminPriceValidationResult>('/pricing-center/validate', payload);
  },

  preview(payload: AdminPricePreviewInput) {
    return http.post<AdminPricePreviewResponse>('/pricing-center/preview', payload);
  },
};

export default adminPriceApi;
