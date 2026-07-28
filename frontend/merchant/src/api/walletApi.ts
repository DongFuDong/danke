import { http, type QueryParams, type RequestOptions } from './http';
import type {
  MerchantListResponse,
  MerchantWalletLedgerItem,
  MerchantWalletSummary,
  MerchantWithdrawRequestItem,
} from './types/merchant';

function normalizeListPayload<T extends Record<string, unknown>>(payload: unknown): MerchantListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items)
    ? record.items
    : Array.isArray(record.list)
      ? record.list
      : Array.isArray(record.data)
        ? record.data
        : [];
  const meta = typeof record.meta === 'object' && record.meta !== null ? record.meta : {};

  return {
    items: items as T[],
    meta: meta as MerchantListResponse<T>['meta'],
  };
}

export const walletApi = {
  getWalletSummary(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http.get<MerchantWalletSummary>('/finance/wallet-summary', {
      ...options,
      query: {
        ...(query as QueryParams),
        ...options.query,
      },
    });
  },

  listLedger(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/finance/ledger', {
        ...options,
        query: {
          ...(query as QueryParams),
          ...options.query,
        },
      })
      .then((payload) => normalizeListPayload<MerchantWalletLedgerItem>(payload));
  },

  listWithdrawRequests(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/finance/withdraw-requests', {
        ...options,
        query: {
          ...(query as QueryParams),
          ...options.query,
        },
      })
      .then((payload) => normalizeListPayload<MerchantWithdrawRequestItem>(payload));
  },

  createWithdrawRequest(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/withdraw-requests', payload, options);
  },
};

export default walletApi;
