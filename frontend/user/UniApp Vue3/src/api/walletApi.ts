import {
  adaptLegacyRechargeOrderPayload,
  normalizeRechargeOrder,
  normalizeRechargeOrderList,
  normalizeRechargePlanList,
  normalizeWalletSummary,
  normalizeWalletTransactionList,
} from './compat/memberCompat';
import { http, type RequestOptions } from './http';
import type {
  CompatibleRechargeOrder,
  CompatibleRechargePlan,
  CompatibleWalletSummary,
  RechargeOrderListResponse,
  WalletTransactionListResponse,
} from './types/member';

export interface WalletTransactionListParams {
  page?: number;
  page_size?: number;
  store_id?: string | number;
  direction?: string;
}

export interface RechargePlanListParams {
  store_id?: string | number;
  scene?: string;
}

export interface RechargeOrderPayload {
  plan_id?: string | number;
  recharge_plan_id?: string | number;
  store_id?: string | number;
}

export interface LegacyRechargeOrderPayload {
  recharge_id?: string | number;
  store_id?: string | number;
}

export interface RechargeOrderListParams {
  page?: number;
  page_size?: number;
  status?: string;
}

export const walletApi = {
  getWalletSummary(options: RequestOptions = {}) {
    return http.get<unknown>('/wallets', options).then(normalizeWalletSummary);
  },

  listWalletTransactions(
    params: WalletTransactionListParams = {},
    options: RequestOptions = {},
  ) {
    return http
      .get<unknown>('/wallet/transactions', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeWalletTransactionList);
  },

  listRechargePlans(
    params: RechargePlanListParams = {},
    options: RequestOptions = {},
  ) {
    return http
      .get<unknown>('/recharge-plans', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeRechargePlanList);
  },

  createRechargeOrder(
    payload: RechargeOrderPayload | LegacyRechargeOrderPayload,
    options: RequestOptions = {},
  ) {
    return http
      .post<unknown>('/recharge-orders', adaptLegacyRechargeOrderPayload(payload as Record<string, unknown>), options)
      .then(normalizeRechargeOrder);
  },

  listRechargeOrders(
    params: RechargeOrderListParams = {},
    options: RequestOptions = {},
  ) {
    return http
      .get<unknown>('/recharge-orders', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeRechargeOrderList);
  },
};

export default walletApi;
