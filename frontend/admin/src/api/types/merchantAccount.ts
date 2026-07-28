import type { PaginationMeta } from './franchisee';

export interface MerchantAccountFilter {
  page?: number;
  page_size?: number;
  keyword?: string;
  status?: string;
  franchisee_id?: number | string;
  store_id?: number | string;
}

export interface MerchantIdentitySummary {
  id: number;
  identity_type: string;
  identifier: string;
  identity_status: string;
  is_primary: boolean;
  legacy_account_type?: string | null;
  bound_at?: string | null;
  unbound_at?: string | null;
}

export interface MerchantRoleBinding {
  id: number;
  role_id: number;
  role_code: string;
  role_name: string;
  role_scope: string;
  membership_identifier?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  status: string;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface MerchantStoreScopeBinding {
  id: number;
  membership_identifier?: string | null;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  scope_mode: string;
  scope_mode_text: string;
  scope_group_key?: string | null;
  store_ids_snapshot: number[];
  data_scope_version: number;
  status: string;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface MerchantAccountSummary {
  id: number;
  legacy_staff_id?: number | null;
  display_name: string;
  account?: string | null;
  status: string;
  status_text: string;
  default_franchisee_id?: number | null;
  default_franchisee_name?: string | null;
  default_store_id?: number | null;
  default_store_name?: string | null;
  account_type_hint?: string | null;
  mobile?: string | null;
  last_login_at?: string | null;
  password_upgraded_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  identities: MerchantIdentitySummary[];
  roles: MerchantRoleBinding[];
  store_scopes: MerchantStoreScopeBinding[];
  role_summary: string;
  store_scope_summary: string;
}

export interface MerchantLoginLogRecord {
  id: number;
  account_input: string;
  login_channel: string;
  selected_franchisee_id?: number | null;
  selected_store_id?: number | null;
  successful: boolean;
  failure_reason?: string | null;
  request_ip?: string | null;
  occurred_at?: string | null;
}

export interface MerchantPermissionLogRecord {
  id: number;
  operator_user_id?: number | null;
  role_id?: number | null;
  permission_id?: number | null;
  action: string;
  legacy_auth_code?: string | null;
  change_snapshot?: Record<string, unknown> | null;
  occurred_at?: string | null;
}

export interface MerchantAccountDetail extends MerchantAccountSummary {
  login_logs: MerchantLoginLogRecord[];
  permission_logs: MerchantPermissionLogRecord[];
}

export interface MerchantAccountListResponse {
  items: MerchantAccountSummary[];
  meta: PaginationMeta;
}

export interface MerchantAccountStatusPayload {
  status: 'active' | 'disabled' | 'draft';
  reason?: string;
  operator_user_id?: number;
}

export interface MerchantAccountUpsertPayload {
  display_name: string;
  account?: string;
  password?: string;
  mobile?: string | null;
  status?: 'active' | 'disabled' | 'draft';
  default_franchisee_id?: number | null;
  default_store_id?: number | null;
  account_type_hint?: string | null;
  role_ids?: number[];
  store_scope_store_ids?: number[];
  operator_user_id?: number;
}

export interface MerchantPasswordResetPayload {
  password: string;
  operator_user_id?: number;
}

export interface MerchantRoleTemplate {
  id: number;
  role_code: string;
  role_name: string;
  role_scope: string;
  status: string;
  status_text: string;
  is_system: boolean;
  description?: string | null;
  permission_count: number;
  permission_codes: string[];
  permissions: MerchantPermissionCatalogItem[];
  created_at?: string | null;
  updated_at?: string | null;
}

export interface MerchantPermissionCatalogItem {
  id?: number | null;
  code: string;
  label: string;
  category: string;
  scope: string;
  status: string;
  description?: string | null;
}

export interface MerchantPermissionCenterResponse {
  permission_codes: MerchantPermissionCatalogItem[];
  roles: MerchantRoleTemplate[];
  legacy_mapping_count: number;
  menu_and_action_are_separate: boolean;
}

export interface MerchantRoleBindPayload {
  role_ids: number[];
  membership_identifier?: string | null;
  franchisee_id?: number | null;
  store_id?: number | null;
  operator_user_id?: number;
}

export interface MerchantStoreScopePayload {
  scope_mode: 'single_store' | 'multi_store' | 'all_franchisee_stores' | 'agent_authorized_stores';
  membership_identifier?: string | null;
  franchisee_id?: number | null;
  store_id?: number | null;
  store_ids?: number[];
  scope_group_key?: string | null;
  data_scope_version?: number;
  operator_user_id?: number;
}
