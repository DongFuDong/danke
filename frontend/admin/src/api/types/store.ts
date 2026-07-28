export interface StoreListFilter {
  page?: number;
  page_size?: number;
  franchisee_id?: number;
  city?: string;
  status?: string;
  open_status?: string;
  device_online_status?: string;
  business_type?: string;
  keyword?: string;
}

export interface StorePaginationMeta {
  current_page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
}

export interface StoreSummary {
  id: number;
  franchisee_id: number;
  franchisee_name?: string | null;
  legacy_store_id?: number | null;
  code?: string | null;
  name: string;
  display_name?: string | null;
  city?: string | null;
  district?: string | null;
  address_line?: string | null;
  status: string;
  status_text: string;
  open_status: string;
  open_status_text: string;
  primary_business_type: string;
  store_types: string[];
  contact_name?: string | null;
  contact_mobile?: string | null;
  service_phone?: string | null;
  device_count: number;
  online_device_count: number;
  offline_device_count: number;
  device_online_status: string;
  device_online_status_text: string;
  updated_at?: string | null;
}

export interface StoreBusinessHourItem {
  id?: number;
  store_id: number;
  business_type: string;
  weekday: number | null;
  enabled: boolean;
  start_time?: string | null;
  end_time?: string | null;
  cross_day: boolean;
}

export interface StoreStatusLogRecord {
  id: number;
  store_id: number;
  from_status: string;
  from_status_text: string;
  to_status: string;
  to_status_text: string;
  reason: string;
  operator_id?: number | null;
  operator_type?: string | null;
  occurred_at?: string | null;
}

export interface StoreThirdPartyBindingItem {
  id: number;
  channel: string;
  business_type: string;
  binding_status: string;
  external_store_id?: string | null;
  external_shop_id?: string | null;
  external_org_id?: string | null;
  bound_at?: string | null;
  unbound_at?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface StoreThirdPartyBindingSummary {
  total_bindings: number;
  active_binding_count: number;
  channels: string[];
  items: StoreThirdPartyBindingItem[];
}

export interface StoreDetailBasicInfo {
  id: number;
  franchisee_id: number;
  franchisee_name?: string | null;
  legacy_store_id?: number | null;
  code?: string | null;
  name: string;
  display_name?: string | null;
  short_name?: string | null;
  status: string;
  status_text: string;
  open_status: string;
  open_status_text: string;
  primary_business_type: string;
  store_types: string[];
  contact_name?: string | null;
  contact_mobile?: string | null;
  service_phone?: string | null;
  province?: string | null;
  city?: string | null;
  district?: string | null;
  address_line?: string | null;
  description?: string | null;
  notice?: string | null;
  geo_lat?: string | number | null;
  geo_lng?: string | number | null;
  meta?: Record<string, unknown> | null;
  profile_meta?: Record<string, unknown> | null;
  published_at?: string | null;
  renewed_at?: string | null;
  expired_at?: string | null;
  device_count: number;
  online_device_count: number;
  offline_device_count: number;
  device_online_status: string;
  device_online_status_text: string;
  updated_at?: string | null;
}

export interface StoreDetailResponse {
  id: number;
  name: string;
  status: string;
  status_text: string;
  open_status: string;
  open_status_text: string;
  device_online_status: string;
  device_online_status_text: string;
  basic_info: StoreDetailBasicInfo;
  business_hours: StoreBusinessHourItem[];
  feature_flags: StoreFeatureFlagItem[];
  images: StoreImageItem[];
  wifi_info: StoreWifiInfo;
  status_logs: StoreStatusLogRecord[];
  third_party_binding_summary: StoreThirdPartyBindingSummary;
  supported_business_types: string[];
}

export interface StoreListResponse {
  items: StoreSummary[];
  meta: StorePaginationMeta;
  supported_business_types: string[];
}

export interface StoreUpsertPayload {
  legacy_store_id?: number | null;
  franchisee_id: number;
  code?: string | null;
  name: string;
  display_name?: string | null;
  short_name?: string | null;
  status?: string;
  open_status?: string;
  primary_business_type?: string | null;
  store_types?: string[];
  contact_name?: string | null;
  contact_mobile?: string | null;
  service_phone?: string | null;
  province?: string | null;
  city?: string | null;
  district?: string | null;
  address_line?: string | null;
  description?: string | null;
  notice?: string | null;
  geo_lat?: string | null;
  geo_lng?: string | null;
  renewed_at?: string | null;
  expired_at?: string | null;
  status_reason?: string | null;
  operator_id?: number | null;
}

export interface StoreStatusPayload {
  status: 'active' | 'paused';
  reason?: string;
  operator_id?: number | null;
}

export interface StoreStatusChangeResponse {
  store: StoreDetailResponse;
  status_logs: StoreStatusLogRecord[];
}

export interface StoreFeatureFlagItem {
  id?: number | null;
  store_id: number;
  business_type: string;
  feature_code: string;
  enabled: boolean;
  source?: string | null;
  meta?: Record<string, unknown> | null;
}

export interface StoreImageItem {
  id?: number | null;
  store_id?: number;
  business_type?: string | null;
  image_type: string;
  image_url: string;
  sort_order: number;
  is_cover: boolean;
  meta?: Record<string, unknown> | null;
}

export interface StoreWifiInfo {
  wifi_name?: string | null;
  wifi_password?: string | null;
  wifi_notice?: string | null;
}

export interface StoreThirdPartyBindingPayload {
  id?: number | null;
  channel: string;
  business_type?: string | null;
  binding_status: 'draft' | 'active' | 'paused' | 'unbound';
  external_store_id?: string | null;
  external_shop_id?: string | null;
  external_org_id?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface StoreGroupBuyingPlatformSettings {
  enabled: boolean;
  sale_status: 'draft' | 'active' | 'paused';
  display_name?: string | null;
  product_title?: string | null;
  booking_notice?: string | null;
  applicable_business_types: string[];
  support_reservation: boolean;
  support_walk_in: boolean;
  support_renewal: boolean;
  support_refund_sync: boolean;
}

export interface StoreGroupBuyingChannelSetting {
  channel: string;
  channel_label: string;
  enabled: boolean;
  binding_status: 'draft' | 'active' | 'paused' | 'unbound';
  external_store_id?: string | null;
  external_product_id?: string | null;
  external_sku_id?: string | null;
  verify_mode: 'manual' | 'auto';
  settlement_mode: 'channel_direct' | 'merchant_settlement';
  remarks?: string | null;
}

export interface StoreGroupBuyingThirdPartySettings {
  enabled: boolean;
  auto_sync_inventory: boolean;
  auto_sync_writeoff: boolean;
  channels: StoreGroupBuyingChannelSetting[];
}

export interface StoreGroupBuyingSettings {
  store_id: number;
  platform_group_buying: StoreGroupBuyingPlatformSettings;
  third_party_group_buying: StoreGroupBuyingThirdPartySettings;
}

export interface StoreInitializationPreview {
  module: string;
  status: string;
  preview: {
    template_id: number;
    template_name: string;
    stores: Array<Record<string, unknown>>;
    rooms: Array<Record<string, unknown>>;
    devices: Array<Record<string, unknown>>;
    prices: Array<Record<string, unknown>>;
    meta?: Record<string, unknown>;
  };
  message: string;
}

export interface StoreInitializationJob {
  id: number;
  store_template_id?: number | null;
  job_no: string;
  status: string;
  attempt_count: number;
  current_step: string;
  request_payload?: Record<string, unknown> | null;
  template_snapshot?: Record<string, unknown> | null;
  result_summary?: Record<string, unknown> | null;
  failure_reason?: string | null;
  started_at?: string | null;
  finished_at?: string | null;
  meta?: Record<string, unknown> | null;
}

export interface StoreInitializationLogItem {
  id?: number;
  job_id?: number;
  attempt_number?: number;
  step: string;
  status: string;
  message?: string | null;
  context?: Record<string, unknown> | null;
  occurred_at?: string | null;
}

export interface StoreInitializationJobResponse {
  module: string;
  status: string;
  job: StoreInitializationJob;
  logs: StoreInitializationLogItem[];
  message: string;
}

export interface StoreInitializationLogsResponse {
  module: string;
  status: string;
  job_id: number;
  items: StoreInitializationLogItem[];
  message: string;
}

export interface StoreOverviewRoomItem {
  id: number;
  name: string;
  code: string;
  room_type_name?: string | null;
  status: string;
  enabled_flag: boolean;
  current_state: string;
  current_state_text: string;
  current_order_id?: number | null;
  last_changed_at?: string | null;
}

export interface StoreOverviewRoomSummary {
  total_rooms: number;
  enabled_rooms: number;
  in_use_rooms: number;
  idle_rooms: number;
  wait_clean_rooms: number;
  maintenance_rooms: number;
  items: StoreOverviewRoomItem[];
}

export interface StoreOverviewDeviceItem {
  id: number;
  device_no: string;
  name: string;
  status: string;
  online_status: string;
  online_status_text: string;
  device_type: string;
  device_type_code: string;
  current_room_id?: number | null;
}

export interface StoreOverviewDeviceSummary {
  total_devices: number;
  online_devices: number;
  offline_devices: number;
  warning_devices: number;
  items: StoreOverviewDeviceItem[];
}

export interface StoreOverviewPriceSummary {
  scope: string;
  version?: string | null;
  effective_at?: string | null;
  status: string;
  summary: string;
  matched_version?: Record<string, unknown> | null;
}

export interface StoreOverviewSevenDayMetrics {
  days: number;
  order_count: number;
  revenue_amount: string;
  room_utilization?: string | number | null;
  room_utilization_label?: string | null;
  is_placeholder: boolean;
}

export interface StoreOverviewExceptionMetric {
  count: number;
  is_placeholder: boolean;
}

export interface StoreOverviewExceptionItem {
  code: string;
  label: string;
  count: number;
  is_placeholder: boolean;
}

export interface StoreOverviewExceptionSummary {
  offline_devices: StoreOverviewExceptionMetric;
  exception_orders: StoreOverviewExceptionMetric;
  wait_clean_timeout: StoreOverviewExceptionMetric;
  items: StoreOverviewExceptionItem[];
}

export interface StoreOverviewJumpLinks {
  rooms: string;
  devices: string;
  prices: string;
}

export interface StoreOverviewStoreSummary {
  id: number;
  name: string;
  display_name?: string | null;
  status: string;
  status_text: string;
  open_status: string;
  open_status_text: string;
  device_online_status: string;
  device_online_status_text: string;
  franchisee_name?: string | null;
  city?: string | null;
  district?: string | null;
  address_line?: string | null;
  primary_business_type: string;
  device_count: number;
  online_device_count: number;
  offline_device_count: number;
}

export interface StoreOverview360Response {
  store_summary: StoreOverviewStoreSummary;
  room_overview: StoreOverviewRoomSummary;
  device_overview: StoreOverviewDeviceSummary;
  price_overview: StoreOverviewPriceSummary;
  seven_day_metrics: StoreOverviewSevenDayMetrics;
  exception_overview: StoreOverviewExceptionSummary;
  jump_links: StoreOverviewJumpLinks;
}
