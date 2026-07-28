export interface FranchiseeListFilter {
  page?: number;
  page_size?: number;
  name?: string;
  contact_name?: string;
  contact_mobile?: string;
  status?: string;
}

export interface PaginationMeta {
  current_page?: number;
  page_size?: number;
  total?: number;
  total_pages?: number;
}

export interface FranchiseeSummary {
  id: number;
  legacy_com_id?: number | null;
  name: string;
  status: string;
  status_text: string;
  parent_franchisee_id?: number | null;
  parent_name?: string | null;
  contact_name?: string | null;
  contact_mobile?: string | null;
  settlement_subject_name?: string | null;
  store_count: number;
  cumulative_revenue: string;
  withdrawable_amount: string;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface FranchiseeContractSummary {
  id: number;
  contract_no: string;
  status: string;
  signed_at?: string | null;
  effective_at?: string | null;
  expired_at?: string | null;
}

export interface FranchiseeStatusLogRecord {
  id: number;
  franchisee_id: number;
  from_status: string;
  from_status_text: string;
  to_status: string;
  to_status_text: string;
  reason: string;
  operator_id?: number | null;
  occurred_at?: string | null;
}

export interface FranchiseeStoreSummary {
  id: number;
  franchisee_id: number;
  code?: string | null;
  name: string;
  status: string;
  open_status: string;
  primary_business_type: string;
  contact_name?: string | null;
  contact_mobile?: string | null;
  published_at?: string | null;
  renewed_at?: string | null;
  expired_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface FranchiseeFinanceSummary {
  wallet_count: number;
  opening_balance: string;
  available_balance: string;
  frozen_balance: string;
  total_posted_amount: string;
  total_withdrawn_amount: string;
  withdraw_request_count: number;
  pending_review_count: number;
  pending_review_amount: string;
  approved_amount: string;
  paid_amount: string;
}

export interface FranchiseeRevenueSharingConfig {
  exists: boolean;
  rule_id?: number | null;
  rule_code?: string | null;
  rule_name?: string | null;
  status: string;
  description?: string | null;
  version_id?: number | null;
  version_no?: number | null;
  version_tag?: string | null;
  settlement_base_mode: string;
  include_principal_balance_flag: boolean;
  include_gift_balance_flag: boolean;
  include_third_party_subsidy_flag: boolean;
  platform_rate: string;
  franchisee_rate: string;
  agent_rate: string;
  withdraw_fee_ratio: string;
  agent_withdraw_fee_ratio: string;
  updated_at?: string | null;
  legacy_com_id?: number | null;
  history?: FranchiseeOperationLogRecord[];
}

export interface FranchiseeRevenueSharingPayload {
  rule_name?: string | null;
  description?: string | null;
  settlement_base_mode?: string | null;
  include_principal_balance_flag?: boolean;
  include_gift_balance_flag?: boolean;
  include_third_party_subsidy_flag?: boolean;
  platform_rate?: string | number | null;
  franchisee_rate?: string | number | null;
  agent_rate?: string | number | null;
  withdraw_fee_ratio?: string | number | null;
  agent_withdraw_fee_ratio?: string | number | null;
  operator_user_id?: number | null;
  remark?: string | null;
}

export interface FranchiseeOperationLogRecord {
  id: string | number;
  source: string;
  action: string;
  operator_id?: number | null;
  operator_user_id?: number | null;
  before_snapshot?: Record<string, unknown> | null;
  after_snapshot?: Record<string, unknown> | null;
  remark?: string | null;
  occurred_at?: string | null;
}

export interface FranchiseeRevenueSharingResponse {
  config: FranchiseeRevenueSharingConfig;
  history: FranchiseeOperationLogRecord[];
}

export interface FranchiseeDetailResponse {
  id: number;
  name: string;
  status: string;
  status_text: string;
  basic_info: {
    id: number;
    legacy_com_id?: number | null;
    name: string;
    status: string;
    status_text: string;
    parent_franchisee_id?: number | null;
    parent_name?: string | null;
    contact_name?: string | null;
    contact_mobile?: string | null;
    settlement_subject_name?: string | null;
    remarks?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
  };
  metrics: {
    store_count: number;
    cumulative_revenue: string;
    withdrawable_amount: string;
  };
  stores: FranchiseeStoreSummary[];
  finance_summary: FranchiseeFinanceSummary;
  revenue_sharing: FranchiseeRevenueSharingConfig;
  current_contract?: FranchiseeContractSummary | null;
  status_logs: FranchiseeStatusLogRecord[];
  operation_logs: FranchiseeOperationLogRecord[];
}

export interface FranchiseeListResponse {
  items: FranchiseeSummary[];
  meta: PaginationMeta;
}

export interface FranchiseeUpsertPayload {
  legacy_com_id?: number | null;
  name: string;
  status?: string;
  parent_franchisee_id?: number | null;
  contact_name?: string | null;
  contact_mobile?: string | null;
  settlement_subject_name?: string | null;
  remarks?: string | null;
}

export interface FranchiseeStatusPayload {
  status: 'active' | 'frozen';
  reason?: string;
  operator_id?: number;
}

export interface FranchiseeStatusChangeResponse {
  franchisee: FranchiseeDetailResponse;
  status_log?: FranchiseeStatusLogRecord | null;
}
