import {
  adaptLegacyPriceRulePayload,
  normalizePackagePricePlanList,
  normalizePriceRule,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { PackagePricePlanListResponse, PriceRule } from './types/storeRoom';

export const priceRuleApi = {
  listSegmentRules(categoryId: string | number, options: RequestOptions = {}): Promise<PriceRule> {
    return http
      .get<unknown>(`/room-categories/${encodeURIComponent(String(categoryId))}/segment-price-rules`, options)
      .then(normalizePriceRule);
  },

  updateSegmentRules(
    categoryId: string | number,
    payload: Record<string, unknown>,
    options: RequestOptions = {},
  ): Promise<PriceRule> {
    return http
      .put<unknown>(`/room-categories/${encodeURIComponent(String(categoryId))}/segment-price-rules`, adaptLegacyPriceRulePayload(payload), options)
      .then(normalizePriceRule);
  },

  listPackagePricePlans(
    storeId: string | number,
    query: Record<string, unknown> = {},
    options: RequestOptions = {},
  ): Promise<PackagePricePlanListResponse> {
    const normalizedQuery: QueryParams = {
      ...(query as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/package-price-plans`, {
        ...options,
        storeId,
        query: normalizedQuery,
      })
      .then(normalizePackagePricePlanList);
  },

  updatePackagePricePlans(
    storeId: string | number,
    payload: Record<string, unknown>,
    options: RequestOptions = {},
  ): Promise<Record<string, unknown>> {
    return http.put<Record<string, unknown>>(`/stores/${encodeURIComponent(String(storeId))}/package-price-plans`, payload, {
      ...options,
      storeId,
    });
  },
};

export default priceRuleApi;
