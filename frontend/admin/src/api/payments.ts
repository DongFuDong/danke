import { http } from '@/api/http';

export interface PaymentTroubleshootingFilters {
  page?: number;
  page_size?: number;
  order_no?: string;
  legacy_order_no?: string;
  payment_order_no?: string;
  payment_transaction_no?: string;
  refund_no?: string;
  store_id?: string | number;
  franchisee_id?: string | number;
  status?: string;
  channel_code?: string;
  callback_status?: string;
  callback_type?: string;
  business_type?: string;
}

export interface PaymentTroubleshootingIssue {
  code: string;
  level: 'info' | 'warning' | 'error' | string;
  message: string;
}

export interface PaymentTransactionSummary {
  payment_transaction_no: string;
  payment_order_no: string;
  transaction_no?: string | null;
  out_trade_no?: string | null;
  order_no?: string | null;
  legacy_order_no?: string | null;
  business_type?: string | null;
  business_no?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  channel_code: string;
  channel_text: string;
  status: string;
  status_text: string;
  order_status?: string | null;
  requested_amount: string;
  confirmed_amount: string;
  summary_amount: string;
  currency: string;
  payer_id?: string | null;
  pay_scene?: string | null;
  paid_at?: string | null;
  reconciled_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  callback_log_count: number;
  diagnosis: {
    healthy: boolean;
    issues: PaymentTroubleshootingIssue[];
  };
}

export interface RefundSummary {
  refund_no: string;
  refund_transaction_no?: string | null;
  payment_order_no?: string | null;
  payment_transaction_no?: string | null;
  channel_refund_no?: string | null;
  business_order_no: string;
  legacy_order_no?: string | null;
  business_type: string;
  channel_type: string;
  channel_text: string;
  status: string;
  status_text: string;
  refund_transaction_status?: string | null;
  requested_amount: string;
  approved_amount: string;
  succeeded_amount: string;
  currency: string;
  reason?: string | null;
  rejection_reason?: string | null;
  needs_manual_compensation: boolean;
  order_no?: string | null;
  order_status?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  room_state?: string | null;
  room_state_changed_at?: string | null;
  reviewed_at?: string | null;
  executed_at?: string | null;
  closed_at?: string | null;
  refunded_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  diagnosis: {
    healthy: boolean;
    issues: PaymentTroubleshootingIssue[];
  };
}

export interface CallbackLogRecord {
  callback_log_no: string;
  payment_transaction_no?: string | null;
  payment_order_no?: string | null;
  order_no?: string | null;
  business_type?: string | null;
  business_no?: string | null;
  channel_code: string;
  channel_text: string;
  callback_type?: string | null;
  status: string;
  status_text: string;
  signature_verified: boolean;
  callback_identity?: string | null;
  idempotency_key?: string | null;
  received_at?: string | null;
  processed_at?: string | null;
  created_at?: string | null;
  duplicate_callback_count: number;
  duplicate_idempotency_count: number;
  meta?: Record<string, unknown> | null;
  payload?: Record<string, unknown> | null;
  diagnosis_tags: string[];
}

export interface PaymentTroubleshootingListResponse<T> {
  items: T[];
  meta: {
    page?: number;
    page_size?: number;
    total?: number;
    page_count?: number;
  };
  filters?: Record<string, unknown>;
}

export interface PaymentTroubleshootingDiagnostics {
  payment_success_without_order_update: Array<Record<string, unknown>>;
  refund_success_without_room_release: Array<Record<string, unknown>>;
  duplicate_callbacks: Array<Record<string, unknown>>;
  idempotency_risks: Array<Record<string, unknown>>;
  reconciliation_differences: Array<Record<string, unknown>>;
  replay_entrypoints: Array<{
    type: string;
    route: string;
    description: string;
  }>;
}

function normalizeListPayload<T>(payload: unknown): PaymentTroubleshootingListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], meta: {} };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as T[]) : [],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as PaymentTroubleshootingListResponse<T>['meta']) : {},
    filters: typeof record.filters === 'object' && record.filters !== null ? (record.filters as Record<string, unknown>) : undefined,
  };
}

export const adminPaymentApi = {
  transactions(params: PaymentTroubleshootingFilters = {}) {
    return http.get<unknown>('/payments/transactions', { params }).then(normalizeListPayload<PaymentTransactionSummary>);
  },

  refunds(params: PaymentTroubleshootingFilters = {}) {
    return http.get<unknown>('/payments/refunds', { params }).then(normalizeListPayload<RefundSummary>);
  },

  callbackLogs(params: PaymentTroubleshootingFilters = {}) {
    return http.get<unknown>('/payments/callback-logs', { params }).then(normalizeListPayload<CallbackLogRecord>);
  },

  diagnostics(params: Pick<PaymentTroubleshootingFilters, 'store_id' | 'payment_order_no' | 'status'> = {}) {
    return http.get<PaymentTroubleshootingDiagnostics>('/payments/diagnostics', { params });
  },
};

export default adminPaymentApi;
