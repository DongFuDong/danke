export interface PaginationMeta {
  current_page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
  next_cursor?: string | null;
}

export interface AdminOrderFilterModel {
  page?: number;
  page_size?: number;
  order_no?: string;
  franchisee_id?: string | number | null;
  store_id?: string | number | null;
  order_status?: string | null;
  payment_status?: string | null;
  time_field?: 'created_at' | 'use_start_at' | null;
  date_from?: string | null;
  date_to?: string | null;
  sort_by?: 'created_at' | 'use_start_at' | 'order_amount' | 'paid_amount' | null;
  sort_order?: 'asc' | 'desc' | null;
  keyword?: string;
  order_type?: string | null;
  room_id?: string | number | null;
  payment_method?: string | null;
  exception_status?: string | null;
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
  renewal_paid_amount?: string | null;
  final_amount?: string | null;
  summary_amount?: string | null;
  order_amount?: string | null;
  breakdown?: Record<string, unknown> | null;
}

export interface OrderTimelineEntry {
  key: string;
  title: string;
  status?: string | null;
  status_text?: string | null;
  occurred_at?: string | null;
  operator_name?: string | null;
  note?: string | null;
  payload?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
}

export interface AdminOrderSummary extends Record<string, unknown> {
  order_no: string;
  member_id?: number | null;
  user_display_name?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  order_type?: string | null;
  order_status: string;
  order_status_text?: string | null;
  payment_status?: string | null;
  payment_status_text?: string | null;
  payment_method?: string | null;
  exception_status?: string | null;
  exception_status_text?: string | null;
  order_amount?: string | null;
  paid_amount?: string | null;
  channel?: string | null;
  channel_text?: string | null;
  created_at?: string | null;
  use_start_at?: string | null;
  use_end_at?: string | null;
  status?: string;
  status_text?: string | null;
  amounts?: OrderAmountInfo | null;
}

export interface AdminOrderExportJobPayload extends AdminOrderFilterModel {}

export interface AdminOrderExportJobResponse extends Record<string, unknown> {
  job_id: string;
  job_no: string;
  status: string;
  filters_snapshot?: Record<string, unknown> | null;
  columns?: string[];
  queued_at?: string | null;
  message?: string | null;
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
  refund_no?: string;
  refund_transaction_no?: string;
  payment_order_no?: string | null;
  payment_transaction_no?: string | null;
  transaction_no?: string | null;
  out_trade_no?: string | null;
  channel_refund_no?: string | null;
  status?: string | null;
  status_text?: string | null;
  channel?: string | null;
  channel_text?: string | null;
  requested_amount?: string | null;
  confirmed_amount?: string | null;
  summary_amount?: string | null;
  refund_amount?: string | null;
  reason?: string | null;
  requested_at?: string | null;
  completed_at?: string | null;
  refunded_at?: string | null;
  reconciled_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  callback_statuses?: string[];
}

export interface OrderEventRecord extends Record<string, unknown> {
  event_no?: string | null;
  event_name: string;
  event_title?: string | null;
  occurred_at?: string | null;
  operator_name?: string | null;
  note?: string | null;
  payload?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
}

export interface OrderDeviceActionRecord extends Record<string, unknown> {
  command_no?: string | null;
  action?: string;
  action_text?: string | null;
  command_type?: string | null;
  command_type_text?: string | null;
  status?: string | null;
  status_text?: string | null;
  device_name?: string | null;
  device_no?: string | null;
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

export interface PaymentTransactionRecord extends Record<string, unknown> {
  payment_transaction_no: string;
  payment_order_no: string;
  transaction_no?: string | null;
  out_trade_no?: string | null;
  status: string;
  status_text?: string | null;
  channel?: string | null;
  channel_text?: string | null;
  currency?: string | null;
  requested_amount?: string | null;
  confirmed_amount?: string | null;
  summary_amount?: string | null;
  payer_id?: string | null;
  pay_scene?: string | null;
  paid_at?: string | null;
  reconciled_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  callback_log_count?: number;
}

export interface RefundTransactionRecord extends OrderRefundRecord {}

export interface OrderBillingSnapshotSummary extends Record<string, unknown> {
  billing_snapshot_id?: string | null;
  billing_snapshot_db_id?: number | null;
  snapshot_type?: string | null;
  scenario?: string | null;
  order_no?: string | null;
  renewal_no?: string | null;
  quote_token?: string | null;
  version_fingerprint?: string | null;
  committed?: boolean;
  captured_at?: string | null;
  line_count?: number;
  summary?: Record<string, unknown> | null;
}

export interface OrderBillingSnapshotGroup extends Record<string, unknown> {
  current?: OrderAmountInfo | null;
  created?: OrderBillingSnapshotSummary | null;
  settlement?: OrderBillingSnapshotSummary | null;
  placeholder?: boolean;
}

export interface OrderDeviceCommandLogRecord {
  log_type: string;
  from_status?: string | null;
  to_status?: string | null;
  message?: string | null;
  payload?: Record<string, unknown> | null;
  created_at?: string | null;
}

export interface OrderDeviceReceiptRecord {
  receipt_no?: string | null;
  source_type?: string | null;
  message_id?: string | null;
  serial?: string | null;
  vendor_request_no?: string | null;
  device_sn?: string | null;
  occurred_at?: string | null;
}

export interface OrderDeviceAlertRecord {
  alert_type: string;
  alert_level?: string | null;
  message?: string | null;
  escalated?: boolean;
  occurred_at?: string | null;
}

export interface OrderDeviceCommandRecord extends Record<string, unknown> {
  command_no: string;
  command_type?: string | null;
  command_type_text?: string | null;
  gateway_code?: string | null;
  request_source?: string | null;
  status?: string | null;
  status_text?: string | null;
  device_id?: number | null;
  device_name?: string | null;
  device_no?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  failure_reason?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  logs?: OrderDeviceCommandLogRecord[];
  receipts?: OrderDeviceReceiptRecord[];
  alerts?: OrderDeviceAlertRecord[];
  is_exception?: boolean;
}

export interface OrderOperationLogRecord extends Record<string, unknown> {
  operation_no?: string | null;
  operation_type: string;
  operation_title?: string | null;
  operator_type?: string | null;
  operator_id?: number | null;
  occurred_at?: string | null;
  payload?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
}

export interface OrderExceptionRecord extends Record<string, unknown> {
  source: string;
  occurred_at?: string | null;
  detected_at?: string | null;
  tag?: string | null;
  reason?: string | null;
  note?: string | null;
  message?: string | null;
  status?: string | null;
  payload?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
}

export interface OrderExceptionRecordGroup extends Record<string, unknown> {
  manual_marks: OrderExceptionRecord[];
  billing_anomalies: OrderExceptionRecord[];
  device_exceptions: OrderExceptionRecord[];
  refund_exceptions: OrderExceptionRecord[];
  items: OrderExceptionRecord[];
}

export interface AdminOrderRefundPayload {
  amount: string;
  reason?: string | null;
  idempotency_key?: string | null;
  callback_url?: string | null;
  metadata?: Record<string, unknown> | null;
  operator_id?: number | null;
  operator_type?: string | null;
}

export interface AdminOrderExceptionMarkPayload {
  tag: string;
  reason: string;
  note?: string | null;
  operator_id: number;
  operator_type?: string | null;
}

export interface AdminOrderActionResponse extends Record<string, unknown> {
  order_no: string;
  status?: string | null;
  manual_mark?: Record<string, unknown> | null;
  refund_transaction?: RefundTransactionRecord | null;
  order_operation_log?: OrderOperationLogRecord | null;
}

export interface AdminOrderDetailResponse extends Record<string, unknown> {
  order_no: string;
  order_type?: string | null;
  status: string;
  status_text?: string | null;
  basic_info: Record<string, unknown>;
  amount_info: OrderAmountInfo;
  items?: Record<string, unknown>[];
  state_timeline?: Record<string, unknown>[];
  status_timeline: OrderTimelineEntry[];
  renewal_records: OrderRenewalRecord[];
  refund_records: OrderRefundRecord[];
  event_records: OrderEventRecord[];
  device_actions: OrderDeviceActionRecord[];
  share_visitors: OrderShareVisitorRecord[];
  share_records?: OrderShareRecord[];
  linked_context?: Record<string, unknown> | null;
  field_scope_note?: Record<string, string> | null;
  payment_transactions: PaymentTransactionRecord[];
  refund_transactions: RefundTransactionRecord[];
  device_commands: OrderDeviceCommandRecord[];
  billing_snapshot: OrderBillingSnapshotGroup;
  billing_breakdown?: Record<string, unknown> | null;
  operation_logs: OrderOperationLogRecord[];
  exception_records: OrderExceptionRecordGroup;
  available_actions?: string[];
}

export interface OrderListResponse<TOrder> {
  items: TOrder[];
  meta: PaginationMeta;
}
