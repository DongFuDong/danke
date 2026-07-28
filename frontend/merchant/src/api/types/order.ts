export interface OrderTimelineEntry {
  key: string;
  title: string;
  status?: string | null;
  status_text?: string | null;
  occurred_at?: string | null;
  operator_name?: string | null;
  note?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface OrderAmountInfo {
  currency?: string | null;
  original_amount?: string | null;
  list_price_amount?: string | null;
  discount_amount?: string | null;
  coupon_amount?: string | null;
  benefit_writeoff_amount?: string | null;
  wallet_principal_amount?: string | null;
  wallet_gift_amount?: string | null;
  channel_paid_amount?: string | null;
  payable_amount?: string | null;
  paid_amount?: string | null;
  refund_amount?: string | null;
  final_amount?: string | null;
  summary_amount?: string | null;
}

export interface OrderSummaryResource extends Record<string, unknown> {
  order_no: string;
  order_type?: string | null;
  status: string;
  status_text?: string | null;
  room_name?: string | null;
  store_name?: string | null;
  payment_method?: string | null;
  exception_status?: string | null;
  created_at?: string | null;
  started_at?: string | null;
  completed_at?: string | null;
  amounts?: OrderAmountInfo | null;
  available_actions?: string[];
}

export interface MerchantOrderFilterModel {
  page?: number;
  page_size?: number;
  keyword?: string;
  order_type?: string | null;
  order_status?: string | null;
  store_id?: string | number | null;
  room_id?: string | number | null;
  payment_method?: string | null;
  date_from?: string | null;
  date_to?: string | null;
  exception_status?: string | null;
}

export interface OrderRenewalRecord extends Record<string, unknown> {
  renewal_no: string;
  status?: string | null;
  status_text?: string | null;
  start_at?: string | null;
  end_at?: string | null;
  duration_minutes?: number | null;
  amounts?: OrderAmountInfo | null;
}

export interface OrderRefundRecord extends Record<string, unknown> {
  refund_no: string;
  status?: string | null;
  status_text?: string | null;
  refund_amount?: string | null;
  reason?: string | null;
  requested_at?: string | null;
  completed_at?: string | null;
}

export interface OrderEventRecord extends Record<string, unknown> {
  event_no?: string | null;
  event_name: string;
  event_title?: string | null;
  occurred_at?: string | null;
  operator_name?: string | null;
  note?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface OrderDeviceActionRecord extends Record<string, unknown> {
  command_no?: string | null;
  action: string;
  action_text?: string | null;
  status?: string | null;
  status_text?: string | null;
  device_name?: string | null;
  room_name?: string | null;
  occurred_at?: string | null;
}

export interface OrderShareVisitorRecord extends Record<string, unknown> {
  visitor_no?: string | null;
  display_name?: string | null;
  permission_level?: string | null;
  permission_text?: string | null;
  status?: string | null;
  status_text?: string | null;
  last_accessed_at?: string | null;
  last_controlled_at?: string | null;
}

export interface OrderShareRecord extends Record<string, unknown> {
  share_code: string;
  status?: string | null;
  status_text?: string | null;
  control_enabled?: boolean;
  created_at?: string | null;
  expires_at?: string | null;
  visitors?: OrderShareVisitorRecord[];
}

export interface OrderDetailResource extends Record<string, unknown> {
  order_no: string;
  order_type?: string | null;
  status: string;
  status_text?: string | null;
  basic_info: Record<string, unknown>;
  amount_info: OrderAmountInfo;
  status_timeline: OrderTimelineEntry[];
  renewal_records: OrderRenewalRecord[];
  refund_records: OrderRefundRecord[];
  event_records: OrderEventRecord[];
  device_actions: OrderDeviceActionRecord[];
  share_visitors: OrderShareVisitorRecord[];
  share_records?: OrderShareRecord[];
  available_actions?: string[];
}

export type { PaginationMeta } from './common';
