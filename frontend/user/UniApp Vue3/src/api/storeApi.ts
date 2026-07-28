import {
  adaptLegacyBusinessHourValidationQuery,
  adaptLegacyStoreListQuery,
  normalizeBusinessHoursValidation,
  normalizeStore,
  normalizeStoreList,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { BusinessHoursValidationResult, Store, StoreListResponse } from './types/storeRoom';

export interface UserStoreListQuery extends Record<string, unknown> {
  keyword?: string;
  store_name?: string;
  storeName?: string;
  latitude?: string | number;
  longitude?: string | number;
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  page?: number;
  page_size?: number;
}

export interface UserStoreBusinessHoursQuery extends Record<string, unknown> {
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  occurred_at?: string;
  occurredAt?: string;
  start_at?: string;
  startAt?: string;
}

export const storeApi = {
  list(query: UserStoreListQuery = {}, options: RequestOptions = {}): Promise<StoreListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyStoreListQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>('/stores', {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeStoreList);
  },

  detail(storeId: string | number, options: RequestOptions = {}): Promise<Store> {
    return http.get<unknown>(`/stores/${encodeURIComponent(String(storeId))}`, options).then(normalizeStore);
  },

  validateBusinessHours(
    storeId: string | number,
    query: UserStoreBusinessHoursQuery = {},
    options: RequestOptions = {},
  ): Promise<BusinessHoursValidationResult> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyBusinessHourValidationQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/business-hours/validate`, {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeBusinessHoursValidation);
  },
};

export default storeApi;
