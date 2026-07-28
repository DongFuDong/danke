import { http, type RequestOptions } from './http';

export interface MerchantStatisticSummary extends Record<string, unknown> {}
export interface MerchantStatisticRoomSummary extends Record<string, unknown> {}

function normalizeRecord<T extends Record<string, unknown>>(payload: unknown): T {
  if (typeof payload !== 'object' || payload === null) {
    return {} as T;
  }

  return payload as T;
}

export const statisticApi = {
  getIndexTotals(payload: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/statistics/index-totals', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeRecord<MerchantStatisticSummary>(result));
  },

  reportDaily(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/statistics/report-daily', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeRecord<MerchantStatisticSummary>(result));
  },

  reportDailyDetailSummary(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/statistics/report-daily-detail-summary', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeRecord<MerchantStatisticSummary>(result));
  },

  reportDailyDetailRoomSummary(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/statistics/report-daily-detail-room-summary', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeRecord<MerchantStatisticRoomSummary>(result));
  },
};

export default statisticApi;
