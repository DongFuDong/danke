import {
  adaptLegacyPricePreviewQuery,
  normalizePackagePricePlanList,
  normalizePriceRule,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { PackagePricePlanListResponse, PriceRule } from './types/storeRoom';

export interface PricePreviewQuery extends Record<string, unknown> {
  start_at?: string;
  startAt?: string;
  start_time?: string;
  startTime?: string;
  duration_minutes?: number;
  durationMinutes?: number;
  duration?: number;
  play_time?: number;
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  package_plan_id?: string | number;
  packagePlanId?: string | number;
  plan_id?: string | number;
  planId?: string | number;
}

export const priceApi = {
  listPackagePlans(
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
        query: normalizedQuery,
      })
      .then(normalizePackagePricePlanList);
  },

  preview(roomId: string | number, query: PricePreviewQuery = {}, options: RequestOptions = {}): Promise<PriceRule> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyPricePreviewQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/rooms/${encodeURIComponent(String(roomId))}/price-preview`, {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizePriceRule);
  },
};

export default priceApi;
