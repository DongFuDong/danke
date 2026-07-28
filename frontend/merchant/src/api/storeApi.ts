import {
  adaptLegacyBusinessHourValidationQuery,
  adaptLegacyStorePayload,
  adaptLegacyStoreQuery,
  normalizeBusinessHoursValidation,
  normalizeDashboard,
  normalizeStore,
  normalizeStoreList,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { BusinessHoursValidationResult, MerchantDashboard, Store, StoreListResponse } from './types/storeRoom';

export interface MerchantStoreQuery extends Record<string, unknown> {
  keyword?: string;
  store_name?: string;
  storeName?: string;
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  page?: number;
  page_size?: number;
}

export const storeApi = {
  current(options: RequestOptions = {}): Promise<Store> {
    return http.get<unknown>('/current-store', options).then(normalizeStore);
  },

  list(query: MerchantStoreQuery = {}, options: RequestOptions = {}): Promise<StoreListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyStoreQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>('/stores', {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeStoreList);
  },

  dashboard(storeId: string | number, options: RequestOptions = {}): Promise<MerchantDashboard> {
    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/dashboard`, {
        ...options,
        storeId,
      })
      .then(normalizeDashboard);
  },

  detail(storeId: string | number, options: RequestOptions = {}): Promise<Store> {
    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}`, {
        ...options,
        storeId,
      })
      .then(normalizeStore);
  },

  update(storeId: string | number, payload: Record<string, unknown>, options: RequestOptions = {}): Promise<Store> {
    return http
      .patch<unknown>(`/stores/${encodeURIComponent(String(storeId))}`, adaptLegacyStorePayload(payload), {
        ...options,
        storeId,
      })
      .then(normalizeStore);
  },

  media(storeId: string | number, options: RequestOptions = {}): Promise<Record<string, unknown>> {
    return http.get<Record<string, unknown>>(`/stores/${encodeURIComponent(String(storeId))}/media`, {
      ...options,
      storeId,
    });
  },

  updateMedia(
    storeId: string | number,
    payload: Record<string, unknown>,
    options: RequestOptions = {},
  ): Promise<Record<string, unknown>> {
    return http.put<Record<string, unknown>>(`/stores/${encodeURIComponent(String(storeId))}/media`, payload, {
      ...options,
      storeId,
    });
  },

  businessHours(storeId: string | number, options: RequestOptions = {}): Promise<Record<string, unknown>> {
    return http.get<Record<string, unknown>>(`/stores/${encodeURIComponent(String(storeId))}/business-hours`, {
      ...options,
      storeId,
    });
  },

  updateBusinessHours(
    storeId: string | number,
    payload: Record<string, unknown>,
    options: RequestOptions = {},
  ): Promise<Record<string, unknown>> {
    return http.put<Record<string, unknown>>(`/stores/${encodeURIComponent(String(storeId))}/business-hours`, payload, {
      ...options,
      storeId,
    });
  },

  validateBusinessHours(
    storeId: string | number,
    query: Record<string, unknown> = {},
    options: RequestOptions = {},
  ): Promise<BusinessHoursValidationResult> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyBusinessHourValidationQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/business-hours/validate`, {
        ...options,
        storeId,
        query: normalizedQuery,
      })
      .then(normalizeBusinessHoursValidation);
  },
};

export default storeApi;
