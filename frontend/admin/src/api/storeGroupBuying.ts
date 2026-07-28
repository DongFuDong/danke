import { http } from '@/api/http';
import type { StoreGroupBuyingSettings, StoreThirdPartyBindingSummary } from '@/api/types/store';

export interface StoreGroupBuyingOperationStoreSummary {
  id: number;
  name: string;
  status: string;
  status_text: string;
  open_status: string;
  open_status_text: string;
}

export interface StoreGroupBuyingOperationBenefitTemplate {
  id: number;
  template_no: string;
  benefit_type: string;
  benefit_type_text: string;
  name: string;
  status: string;
  status_text: string;
  stock_total: number;
  stock_used: number;
  claim_limit_per_user: number;
  valid_from?: string | null;
  valid_until?: string | null;
  legacy_card_id?: number | null;
  legacy_store_name?: string | null;
  channel_type?: string | null;
  channel_label?: string | null;
  external_product_id?: string | null;
  external_sku_id?: string | null;
  mapped_store_ids: number[];
  updated_at?: string | null;
}

export interface StoreGroupBuyingOperationBenefitOrder {
  id: number;
  benefit_order_no: string;
  user_id: number;
  template_id?: number | null;
  template_name?: string | null;
  benefit_type: string;
  benefit_type_text: string;
  status: string;
  status_text: string;
  source_type?: string | null;
  source_type_text?: string | null;
  source_channel?: string | null;
  source_channel_text?: string | null;
  grant_status: string;
  grant_status_text: string;
  payment_order_no?: string | null;
  payment_transaction_no?: string | null;
  third_channel_type?: string | null;
  third_channel_text?: string | null;
  third_voucher_code?: string | null;
  third_verify_id?: string | null;
  paid_at?: string | null;
  created_at?: string | null;
}

export interface StoreGroupBuyingOperationRechargeOrder {
  id: number;
  recharge_order_no: string;
  user_id: number;
  recharge_plan_id?: number | null;
  pay_amount: string;
  gift_amount: string;
  credited_total_amount: string;
  payable_amount: string;
  status: string;
  status_text: string;
  payment_order_no?: string | null;
  payment_transaction_no?: string | null;
  paid_at?: string | null;
  created_at?: string | null;
}

export interface StoreGroupBuyingOperationRechargeRule {
  id: number;
  rule_no: string;
  rule_name: string;
  store_id?: number | null;
  scope_text: string;
  threshold_amount: string;
  reward_type: string;
  reward_type_text: string;
  reward_amount: string;
  enabled: boolean;
  enabled_text: string;
  reward_payload?: Record<string, unknown> | null;
  updated_at?: string | null;
}

export interface StoreGroupBuyingOperationSummary {
  benefit_template_total: number;
  third_party_coupon_total: number;
  member_card_total: number;
  benefit_order_total: number;
  recharge_order_total: number;
  recharge_total_amount: string;
}

export interface StoreGroupBuyingOperationResponse {
  store: StoreGroupBuyingOperationStoreSummary;
  group_buying_settings: StoreGroupBuyingSettings;
  third_party_bindings: StoreThirdPartyBindingSummary;
  benefit_templates: StoreGroupBuyingOperationBenefitTemplate[];
  benefit_orders: StoreGroupBuyingOperationBenefitOrder[];
  recharge_orders: StoreGroupBuyingOperationRechargeOrder[];
  recharge_reward_rules: StoreGroupBuyingOperationRechargeRule[];
  summary: StoreGroupBuyingOperationSummary;
}

export interface StoreGroupBuyingImportResponse {
  group_buying_settings: StoreGroupBuyingSettings;
  third_party_bindings: StoreThirdPartyBindingSummary;
}

function storePath(storeId: number | string, suffix = ''): string {
  const base = `/stores/${encodeURIComponent(String(storeId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminStoreGroupBuyingApi = {
  operations(storeId: number | string) {
    return http.get<StoreGroupBuyingOperationResponse>(storePath(storeId, 'group-buying-operations'));
  },
  importLegacy(storeId: number | string) {
    return http.post<StoreGroupBuyingImportResponse>(storePath(storeId, 'group-buying-import-legacy'));
  },
};

export default adminStoreGroupBuyingApi;
