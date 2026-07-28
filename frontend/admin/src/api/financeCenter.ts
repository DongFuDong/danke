import { http } from '@/api/http';

export interface FinanceGlossaryItem {
  code: string;
  label: string;
  definition: string;
}

export interface FinanceStoreRankingItem {
  store_id: number;
  store_name: string;
  franchisee_id: number;
  payment_amount: string;
  actual_received_amount: string;
  coupon_amount: string;
  benefit_writeoff_amount: string;
  order_count: number;
}

export interface FinanceFranchiseeRankingItem {
  franchisee_id: number;
  franchisee_name: string;
  available_balance: string;
  frozen_balance: string;
  total_posted_amount: string;
  total_withdrawn_amount: string;
  withdraw_request_count: number;
}

export interface FinanceCenterOverviewResponse {
  amount_glossary: FinanceGlossaryItem[];
  summary_cards: Record<string, string | number>;
  store_finance_rankings: FinanceStoreRankingItem[];
  franchisee_finance_rankings: FinanceFranchiseeRankingItem[];
  reconciliation_summary: Record<string, number>;
}

export interface FinanceCenterListResponse<T> {
  items: T[];
  meta: {
    page?: number;
    page_size?: number;
    total?: number;
    page_count?: number;
  };
}

export interface FinanceWithdrawalRecord {
  request_no: string;
  franchisee_id: number;
  franchisee_name?: string | null;
  wallet_type: string;
  amount: string;
  fee_amount: string;
  net_amount: string;
  status: string;
  status_text: string;
  channel_account_id?: string | null;
  payout_no?: string | null;
  payout_status?: string | null;
  channel_type?: string | null;
  external_trade_no?: string | null;
  paid_amount: string;
  channel_resp_code?: string | null;
  channel_resp_desc?: string | null;
  requested_at?: string | null;
  approved_at?: string | null;
  rejected_at?: string | null;
  processed_at?: string | null;
  remark?: string | null;
  available_actions?: string[];
}

export interface FinanceSettlementEntry {
  entry_no: string;
  entry_type: string;
  status: string;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  order_no?: string | null;
  gross_amount: string;
  platform_amount: string;
  franchisee_amount: string;
  agent_amount: string;
  rule_code?: string | null;
  rule_version_no?: number | null;
  source_module?: string | null;
  source_type?: string | null;
  source_id?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface FinanceReconciliationChannelBalance {
  franchisee_id: number;
  franchisee_name?: string | null;
  wallet_type: string;
  system_available_balance: string;
  system_frozen_balance: string;
  channel_available_balance?: string | null;
  difference_amount?: string | null;
  message?: string | null;
}

export interface FinanceReconciliationDifferenceItem {
  difference_no: string;
  run_no: string;
  run_type: string;
  business_key: string;
  difference_type: string;
  status: string;
  created_at?: string | null;
}

export interface FinanceThirdPartyCouponSummary {
  writeoff_count: number;
  successful_writeoff_count: number;
  writeoff_amount: string;
  note?: string | null;
}

export interface FinanceReconciliationResponse {
  channel_balances: FinanceReconciliationChannelBalance[];
  difference_items: FinanceReconciliationDifferenceItem[];
  third_party_coupon_summary: FinanceThirdPartyCouponSummary;
}

function normalizeListPayload<T>(payload: unknown): FinanceCenterListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], meta: {} };
  }

  const record = payload as Record<string, unknown>;
  return {
    items: Array.isArray(record.items) ? (record.items as T[]) : [],
    meta:
      typeof record.meta === 'object' && record.meta !== null
        ? (record.meta as FinanceCenterListResponse<T>['meta'])
        : {},
  };
}

export const adminFinanceCenterApi = {
  overview(params: Record<string, unknown> = {}) {
    return http.get<FinanceCenterOverviewResponse>('/finance-center/overview', { params });
  },

  withdrawals(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/finance-center/withdrawals', { params }).then(normalizeListPayload<FinanceWithdrawalRecord>);
  },

  settlementEntries(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/finance-center/settlement-entries', { params }).then(normalizeListPayload<FinanceSettlementEntry>);
  },

  reconciliation(params: Record<string, unknown> = {}) {
    return http.get<FinanceReconciliationResponse>('/finance-center/reconciliation', { params });
  },

  approveWithdrawal(requestNo: string, operatorId = 0) {
    return http.post(`/finance-center/withdrawals/${requestNo}/approve`, { operator_id: operatorId });
  },

  rejectWithdrawal(requestNo: string, reason: string, operatorId = 0) {
    return http.post(`/finance-center/withdrawals/${requestNo}/reject`, { operator_id: operatorId, reason });
  },

  retryWithdrawalPayout(requestNo: string) {
    return http.post(`/finance-center/withdrawals/${requestNo}/retry-payout`);
  },
};

export default adminFinanceCenterApi;
