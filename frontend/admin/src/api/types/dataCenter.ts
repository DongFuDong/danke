import type {
  AdminDashboardOrderTrendResponse,
  AdminDashboardRevenueTrendResponse,
} from '@/api/types/dashboard';

export interface DataCenterPaginationMeta {
  page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
}

export interface DataCenterJumpQuery {
  [key: string]: string | number | boolean | null | undefined;
}

export interface DataCenterJumpParams {
  [key: string]: string | number;
}

export interface DataCenterJumpLink {
  name?: string | null;
  params?: DataCenterJumpParams | null;
  query?: DataCenterJumpQuery | null;
}

export interface DataCenterJumpLinks {
  store_detail?: DataCenterJumpLink | null;
  franchisee_detail?: DataCenterJumpLink | null;
  orders?: DataCenterJumpLink | null;
  [key: string]: DataCenterJumpLink | null | undefined;
}

export interface DataCenterOverviewQuery {
  stat_date?: string | null;
  days?: number | null;
  franchisee_id?: number | null;
  store_id?: number | null;
}

export interface DataCenterOverviewScope {
  stat_date?: string | null;
  generated_at?: string | null;
  start_date?: string | null;
  end_date?: string | null;
  days?: number | null;
}

export interface DataCenterRankingSection<TItem> {
  metric_code?: string | null;
  metric_label?: string | null;
  items: TItem[];
}

export interface DataCenterStoreRankingItem {
  store_id: number;
  store_name: string;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  city?: string | null;
  district?: string | null;
  revenue_amount: string;
  order_count?: number | null;
  refund_count?: number | null;
  room_utilization_rate?: string | null;
  device_online_rate?: string | null;
  context_text?: string | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterFranchiseeRankingItem {
  franchisee_id: number;
  franchisee_name: string;
  store_count?: number | null;
  active_store_count?: number | null;
  revenue_amount: string;
  order_count?: number | null;
  refund_count?: number | null;
  context_text?: string | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterUtilizationDistributionItem {
  label: string;
  value: string;
  store_count?: number | null;
}

export interface DataCenterUtilizationSummary {
  average_rate: string;
  high_utilization_store_count?: number | null;
  low_utilization_store_count?: number | null;
  distribution?: DataCenterUtilizationDistributionItem[];
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterHotPeriodItem {
  label: string;
  order_count: number;
  revenue_amount?: string | null;
  room_utilization_rate?: string | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterHotPeriodSection {
  items: DataCenterHotPeriodItem[];
}

export interface DataCenterRefundRateSummary {
  refund_rate: string;
  refund_order_count?: number | null;
  total_order_count?: number | null;
  refund_amount?: string | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterDeviceOnlineSummary {
  online_rate: string;
  online_device_count?: number | null;
  offline_device_count?: number | null;
  total_device_count?: number | null;
  affected_store_count?: number | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterPaymentChannelMixItem {
  key: string;
  label: string;
  value: number;
  amount?: string | null;
}

export interface DataCenterPaymentChannelMixSection {
  items: DataCenterPaymentChannelMixItem[];
}

export interface DataCenterReservationConversionSummary {
  conversion_rate: string;
  reservation_count?: number | null;
  converted_count?: number | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterMetricGlossaryItem {
  key: string;
  label: string;
  description: string;
}

export interface DataCenterOverviewResponse {
  scope: DataCenterOverviewScope;
  revenue_trend: AdminDashboardRevenueTrendResponse;
  order_trend: AdminDashboardOrderTrendResponse;
  store_revenue_ranking: DataCenterRankingSection<DataCenterStoreRankingItem>;
  franchisee_revenue_ranking: DataCenterRankingSection<DataCenterFranchiseeRankingItem>;
  room_utilization: DataCenterUtilizationSummary;
  hot_periods: DataCenterHotPeriodSection;
  refund_rate: DataCenterRefundRateSummary;
  device_online_rate: DataCenterDeviceOnlineSummary;
  payment_channel_mix: DataCenterPaymentChannelMixSection;
  reservation_conversion: DataCenterReservationConversionSummary;
  metric_glossary: DataCenterMetricGlossaryItem[];
  jump_links?: DataCenterJumpLinks | null;
}

export interface DataCenterAlertFilterModel {
  status?: 'pending' | 'ignored' | 'recovered' | '';
  rule_code?: string;
  severity?: 'warning' | 'critical' | '';
  store_id?: number | string | '';
  subject_type?: 'store' | 'room' | '';
  date_from?: string;
  date_to?: string;
  page?: number;
  page_size?: number;
}

export interface DataCenterAlertListItem {
  id: number;
  alert_key: string;
  rule_code: string;
  rule_name?: string | null;
  subject_type: string;
  subject_id: number;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  severity: string;
  status: string;
  title: string;
  summary?: string | null;
  first_detected_at?: string | null;
  last_detected_at?: string | null;
  resolved_at?: string | null;
  latest_stat_date?: string | null;
  payload_json?: Record<string, unknown> | null;
}

export interface DataCenterAlertListResponse {
  items: DataCenterAlertListItem[];
  meta: DataCenterPaginationMeta;
  status_summary: {
    total: number;
    pending: number;
    ignored: number;
    recovered: number;
  };
}

export interface DataCenterAlertDetailResponse {
  id: number;
  alert_key: string;
  rule: {
    code: string;
    name?: string | null;
    type?: string | null;
    subject_type?: string | null;
    config_json?: Record<string, unknown> | null;
  };
  status: string;
  severity: string;
  title: string;
  summary?: string | null;
  first_detected_at?: string | null;
  last_detected_at?: string | null;
  resolved_at?: string | null;
  latest_stat_date?: string | null;
  subject: {
    type: string;
    id: number;
    store_id?: number | null;
    store_name?: string | null;
    room_id?: number | null;
    room_name?: string | null;
  };
  payload_json?: Record<string, unknown> | null;
  store_health_score?: {
    stat_date?: string | null;
    store_id?: number | null;
    total_score?: number | string | null;
    revenue_score?: number | string | null;
    refund_score?: number | string | null;
    device_score?: number | string | null;
    cleaning_score?: number | string | null;
    utilization_score?: number | string | null;
    payload_json?: Record<string, unknown> | null;
  } | null;
  related_device_work_items?: Array<Record<string, unknown>>;
  room_summary?: Record<string, unknown> | null;
}

export interface StoreHealthListFilterModel {
  stat_date?: string;
  franchisee_id?: number | string | '';
  store_id?: number | string | '';
  score_min?: number | string | '';
  score_max?: number | string | '';
  page?: number;
  page_size?: number;
}

export interface StoreHealthListItem {
  stat_date: string;
  store_id: number;
  store_name: string;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  total_score: number;
  revenue_score: number;
  refund_score: number;
  device_score: number;
  cleaning_score: number;
  utilization_score: number;
  risk_level?: string | null;
  payload_json?: Record<string, unknown> | null;
  jump_links?: DataCenterJumpLinks | null;
}

export interface StoreHealthScoreSummary {
  average_score?: number | string | null;
  healthy_count?: number | null;
  attention_count?: number | null;
  risk_count?: number | null;
  total?: number | null;
}

export interface StoreHealthListResponse {
  items: StoreHealthListItem[];
  meta: DataCenterPaginationMeta;
  score_summary: StoreHealthScoreSummary;
}
