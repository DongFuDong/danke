import { http } from '@/api/http';
import type {
  DataCenterAlertDetailResponse,
  DataCenterAlertFilterModel,
  DataCenterAlertListItem,
  DataCenterAlertListResponse,
  DataCenterDeviceOnlineSummary,
  DataCenterFranchiseeRankingItem,
  DataCenterHotPeriodItem,
  DataCenterJumpLink,
  DataCenterJumpLinks,
  DataCenterMetricGlossaryItem,
  DataCenterOverviewQuery,
  DataCenterOverviewResponse,
  DataCenterPaymentChannelMixItem,
  DataCenterRefundRateSummary,
  DataCenterReservationConversionSummary,
  DataCenterStoreRankingItem,
  DataCenterUtilizationDistributionItem,
  DataCenterUtilizationSummary,
  StoreHealthListFilterModel,
  StoreHealthListItem,
  StoreHealthListResponse,
} from '@/api/types/dataCenter';
import type {
  AdminDashboardOrderTrendResponse,
  AdminDashboardRevenueTrendResponse,
} from '@/api/types/dashboard';

function asRecord(value: unknown): Record<string, unknown> | null {
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : null;
}

function asArray(value: unknown): unknown[] {
  return Array.isArray(value) ? value : [];
}

function toStringValue(value: unknown, fallback = ''): string {
  if (typeof value === 'string') {
    return value;
  }

  if (typeof value === 'number' || typeof value === 'boolean') {
    return String(value);
  }

  return fallback;
}

function toNullableString(value: unknown): string | null {
  const result = toStringValue(value, '');
  return result === '' ? null : result;
}

function toNumberValue(value: unknown, fallback = 0): number {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value;
  }

  if (typeof value === 'string' && value.trim() !== '') {
    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed : fallback;
  }

  return fallback;
}

function toNullableNumber(value: unknown): number | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }

  const parsed = toNumberValue(value, Number.NaN);
  return Number.isFinite(parsed) ? parsed : null;
}

function toAmountString(value: unknown): string {
  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return value.toFixed(2);
  }

  return '0.00';
}

function toRateString(value: unknown): string {
  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return value.toFixed(4);
  }

  return '0.0000';
}

function toObjectPayload(value: unknown): Record<string, unknown> | null {
  if (typeof value === 'string' && value.trim() !== '') {
    try {
      const parsed = JSON.parse(value) as unknown;
      return asRecord(parsed);
    } catch {
      return null;
    }
  }

  return asRecord(value);
}

function normalizeJumpLink(value: unknown): DataCenterJumpLink | null {
  const record = asRecord(value);
  if (!record) {
    return null;
  }

  const paramsRecord = asRecord(record.params);
  const queryRecord = asRecord(record.query);

  return {
    name: toNullableString(record.name),
    params: paramsRecord
      ? Object.fromEntries(
          Object.entries(paramsRecord)
            .filter(([, entryValue]) => entryValue !== null && entryValue !== undefined && entryValue !== '')
            .map(([key, entryValue]) => [key, typeof entryValue === 'number' ? entryValue : String(entryValue)]),
        )
      : null,
    query: queryRecord
      ? Object.fromEntries(
          Object.entries(queryRecord)
            .filter(([, entryValue]) => {
              return entryValue === null
                || entryValue === undefined
                || typeof entryValue === 'string'
                || typeof entryValue === 'number'
                || typeof entryValue === 'boolean';
            })
            .map(([key, entryValue]) => [key, entryValue as string | number | boolean | null | undefined]),
        )
      : null,
  };
}

function normalizeJumpLinks(value: unknown): DataCenterJumpLinks | null {
  const record = asRecord(value);
  if (!record) {
    return null;
  }

  return Object.fromEntries(
    Object.entries(record).map(([key, entryValue]) => [key, normalizeJumpLink(entryValue)]),
  ) as DataCenterJumpLinks;
}

function createEmptyRevenueTrend(days = 7): AdminDashboardRevenueTrendResponse {
  return {
    generated_at: '',
    scope: {
      interval: 'day',
      days,
      start_date: '',
      end_date: '',
    },
    legend: [
      { key: 'payment_amount', label: '营收' },
      { key: 'refund_amount', label: '退款' },
      { key: 'net_amount', label: '净额' },
    ],
    series: [],
  };
}

function createEmptyOrderTrend(days = 7): AdminDashboardOrderTrendResponse {
  return {
    generated_at: '',
    scope: {
      interval: 'day',
      days,
      start_date: '',
      end_date: '',
    },
    legend: [
      { key: 'created_orders', label: '已创建' },
      { key: 'paid_orders', label: '已支付' },
      { key: 'exception_orders', label: '异常单' },
    ],
    series: [],
  };
}

function normalizeStoreRankingItem(value: unknown): DataCenterStoreRankingItem {
  const record = asRecord(value) ?? {};
  const jumpLinks = normalizeJumpLinks(record.jump_links);

  return {
    store_id: toNumberValue(record.store_id ?? record.subject_id),
    store_name: toStringValue(record.store_name ?? record.subject_name ?? record.name, '门店'),
    franchisee_id: toNullableNumber(record.franchisee_id),
    franchisee_name: toNullableString(record.franchisee_name),
    city: toNullableString(record.city),
    district: toNullableString(record.district),
    revenue_amount: toAmountString(record.revenue_amount ?? record.metric_value),
    order_count: toNullableNumber(record.order_count),
    refund_count: toNullableNumber(record.refund_count),
    room_utilization_rate: toNullableString(record.room_utilization_rate),
    device_online_rate: toNullableString(record.device_online_rate),
    context_text:
      toNullableString(record.context_text)
      ?? toNullableString(record.franchisee_name)
      ?? toNullableString(record.city),
    jump_links: jumpLinks,
  };
}

function normalizeFranchiseeRankingItem(value: unknown): DataCenterFranchiseeRankingItem {
  const record = asRecord(value) ?? {};
  const storeCount = toNullableNumber(record.store_count);

  return {
    franchisee_id: toNumberValue(record.franchisee_id ?? record.subject_id),
    franchisee_name: toStringValue(record.franchisee_name ?? record.subject_name ?? record.name, 'Franchisee'),
    store_count: storeCount,
    active_store_count: toNullableNumber(record.active_store_count),
    revenue_amount: toAmountString(record.revenue_amount ?? record.metric_value),
    order_count: toNullableNumber(record.order_count),
    refund_count: toNullableNumber(record.refund_count),
    context_text: storeCount !== null ? `门店数 ${storeCount}` : toNullableString(record.context_text),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeUtilizationDistributionItem(value: unknown): DataCenterUtilizationDistributionItem {
  const record = asRecord(value) ?? {};
  return {
    label: toStringValue(record.label ?? record.name, '--'),
    value: toRateString(record.value ?? record.rate ?? record.metric_value),
    store_count: toNullableNumber(record.store_count),
  };
}

function normalizeUtilizationSummary(value: unknown): DataCenterUtilizationSummary {
  const record = asRecord(value) ?? {};
  return {
    average_rate: toRateString(record.average_rate ?? record.rate ?? record.room_utilization_rate),
    high_utilization_store_count: toNullableNumber(record.high_utilization_store_count),
    low_utilization_store_count: toNullableNumber(record.low_utilization_store_count),
    distribution: asArray(record.distribution).map(normalizeUtilizationDistributionItem),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeHotPeriodItem(value: unknown): DataCenterHotPeriodItem {
  const record = asRecord(value) ?? {};
  return {
    label: toStringValue(record.label ?? record.time_range ?? record.name, '--'),
    order_count: toNumberValue(record.order_count ?? record.value),
    revenue_amount: toNullableString(record.revenue_amount),
    room_utilization_rate: toNullableString(record.room_utilization_rate),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeRefundRateSummary(value: unknown): DataCenterRefundRateSummary {
  const record = asRecord(value) ?? {};
  return {
    refund_rate: toRateString(record.refund_rate ?? record.rate),
    refund_order_count: toNullableNumber(record.refund_order_count),
    total_order_count: toNullableNumber(record.total_order_count),
    refund_amount: toNullableString(record.refund_amount),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeDeviceOnlineSummary(value: unknown): DataCenterDeviceOnlineSummary {
  const record = asRecord(value) ?? {};
  return {
    online_rate: toRateString(record.online_rate ?? record.rate ?? record.device_online_rate),
    online_device_count: toNullableNumber(record.online_device_count),
    offline_device_count: toNullableNumber(record.offline_device_count),
    total_device_count: toNullableNumber(record.total_device_count),
    affected_store_count: toNullableNumber(record.affected_store_count),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizePaymentChannelMixItem(value: unknown): DataCenterPaymentChannelMixItem {
  const record = asRecord(value) ?? {};
  const key = toStringValue(record.key ?? record.channel_code, 'unknown');

  const labelMap: Record<string, string> = {
    wechat: '微信支付',
    balance: '余额支付',
    coupon: '卡券抵扣',
    douyin: '抖音券',
  };

  return {
    key,
    label: labelMap[key] ?? toStringValue(record.label ?? record.name, '--'),
    value: toNumberValue(record.value ?? record.transaction_count),
    amount: toNullableString(record.amount ?? record.revenue_amount),
  };
}

function normalizeReservationConversionSummary(value: unknown): DataCenterReservationConversionSummary {
  const record = asRecord(value) ?? {};
  return {
    conversion_rate: toRateString(record.conversion_rate ?? record.rate),
    reservation_count: toNullableNumber(record.reservation_count),
    converted_count: toNullableNumber(record.converted_count),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeMetricGlossaryItem(value: unknown): DataCenterMetricGlossaryItem {
  const record = asRecord(value) ?? {};
  const key = toStringValue(record.key);
  const glossaryMap: Record<string, { label: string; description: string }> = {
    revenue_amount: {
      label: '营收趋势',
      description: '按支付成功时间统计 confirmed_amount，退款金额单独展示，不与营收直接抵消。',
    },
    refund_rate: {
      label: '退款率',
      description: '按当日退款订单数除以当日订单数计算，统计的是订单占比，不是退款金额占比。',
    },
    reservation_conversion: {
      label: '预约转化率',
      description: '按当日创建的预约中 converted_at 不为空的比例计算，用来观察预约转单效率。',
    },
    room_utilization: {
      label: '房间使用率',
      description: '来自日统计表的 room_utilization_rate，取值范围为 0 到 1。',
    },
    device_online_rate: {
      label: '设备在线率',
      description: '来自日统计表的 device_online_rate，取值范围为 0 到 1，仅统计 active 设备。',
    },
  };

  return {
    key,
    label: glossaryMap[key]?.label ?? toStringValue(record.label, '--'),
    description: glossaryMap[key]?.description ?? toStringValue(record.description, ''),
  };
}

function normalizeOverviewPayload(payload: unknown): DataCenterOverviewResponse {
  const record = asRecord(payload) ?? {};
  const scope = asRecord(record.scope) ?? {};
  const revenueTrend = asRecord(record.revenue_trend);
  const orderTrend = asRecord(record.order_trend);
  const storeRanking = asRecord(record.store_revenue_ranking) ?? {};
  const franchiseeRanking = asRecord(record.franchisee_revenue_ranking) ?? {};
  const hotPeriods = asRecord(record.hot_periods) ?? {};
  const paymentChannelMix = asRecord(record.payment_channel_mix) ?? {};

  return {
    scope: {
      stat_date: toNullableString(scope.stat_date ?? scope.date),
      generated_at: toNullableString(scope.generated_at ?? record.generated_at),
      start_date: toNullableString(scope.start_date),
      end_date: toNullableString(scope.end_date),
      days: toNullableNumber(scope.days),
    },
    revenue_trend: revenueTrend
      ? (revenueTrend as unknown as AdminDashboardRevenueTrendResponse)
      : createEmptyRevenueTrend(),
    order_trend: orderTrend
      ? (orderTrend as unknown as AdminDashboardOrderTrendResponse)
      : createEmptyOrderTrend(),
    store_revenue_ranking: {
      metric_code: toNullableString(storeRanking.metric_code),
      metric_label: toNullableString(storeRanking.metric_label),
      items: asArray(storeRanking.items ?? storeRanking.list).map(normalizeStoreRankingItem),
    },
    franchisee_revenue_ranking: {
      metric_code: toNullableString(franchiseeRanking.metric_code),
      metric_label: toNullableString(franchiseeRanking.metric_label),
      items: asArray(franchiseeRanking.items ?? franchiseeRanking.list).map(normalizeFranchiseeRankingItem),
    },
    room_utilization: normalizeUtilizationSummary(record.room_utilization),
    hot_periods: {
      items: asArray(hotPeriods.items ?? record.hot_period_items).map(normalizeHotPeriodItem),
    },
    refund_rate: normalizeRefundRateSummary(record.refund_rate),
    device_online_rate: normalizeDeviceOnlineSummary(record.device_online_rate),
    payment_channel_mix: {
      items: asArray(paymentChannelMix.items ?? record.payment_channel_mix_items).map(normalizePaymentChannelMixItem),
    },
    reservation_conversion: normalizeReservationConversionSummary(record.reservation_conversion),
    metric_glossary: asArray(record.metric_glossary).map(normalizeMetricGlossaryItem),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeAlertListItem(value: unknown): DataCenterAlertListItem {
  const record = asRecord(value) ?? {};
  return {
    id: toNumberValue(record.id),
    alert_key: toStringValue(record.alert_key),
    rule_code: toStringValue(record.rule_code),
    rule_name: toNullableString(record.rule_name),
    subject_type: toStringValue(record.subject_type, 'store'),
    subject_id: toNumberValue(record.subject_id),
    store_id: toNullableNumber(record.store_id),
    store_name: toNullableString(record.store_name),
    room_id: toNullableNumber(record.room_id),
    room_name: toNullableString(record.room_name),
    severity: toStringValue(record.severity, 'warning'),
    status: toStringValue(record.status, 'pending'),
    title: toStringValue(record.title, 'Alert'),
    summary: toNullableString(record.summary),
    first_detected_at: toNullableString(record.first_detected_at),
    last_detected_at: toNullableString(record.last_detected_at),
    resolved_at: toNullableString(record.resolved_at),
    latest_stat_date: toNullableString(record.latest_stat_date),
    payload_json: toObjectPayload(record.payload_json),
  };
}

function normalizeAlertListPayload(payload: unknown): DataCenterAlertListResponse {
  const record = asRecord(payload) ?? {};
  const meta = asRecord(record.meta) ?? {};
  const summary = asRecord(record.status_summary) ?? {};
  return {
    items: asArray(record.items).map(normalizeAlertListItem),
    meta: {
      page: toNullableNumber(meta.page) ?? 1,
      page_size: toNullableNumber(meta.page_size) ?? 20,
      total: toNullableNumber(meta.total) ?? 0,
      total_pages: toNullableNumber(meta.total_pages) ?? 0,
    },
    status_summary: {
      total: toNumberValue(summary.total),
      pending: toNumberValue(summary.pending),
      ignored: toNumberValue(summary.ignored),
      recovered: toNumberValue(summary.recovered),
    },
  };
}

function normalizeAlertDetailPayload(payload: unknown): DataCenterAlertDetailResponse {
  const record = asRecord(payload) ?? {};
  const rule = asRecord(record.rule) ?? {};
  const subject = asRecord(record.subject) ?? {};
  const score = asRecord(record.store_health_score) ?? {};

  return {
    id: toNumberValue(record.id),
    alert_key: toStringValue(record.alert_key),
    rule: {
      code: toStringValue(rule.code),
      name: toNullableString(rule.name),
      type: toNullableString(rule.type),
      subject_type: toNullableString(rule.subject_type),
      config_json: toObjectPayload(rule.config_json),
    },
    status: toStringValue(record.status, 'pending'),
    severity: toStringValue(record.severity, 'warning'),
    title: toStringValue(record.title, 'Alert'),
    summary: toNullableString(record.summary),
    first_detected_at: toNullableString(record.first_detected_at),
    last_detected_at: toNullableString(record.last_detected_at),
    resolved_at: toNullableString(record.resolved_at),
    latest_stat_date: toNullableString(record.latest_stat_date),
    subject: {
      type: toStringValue(subject.type, 'store'),
      id: toNumberValue(subject.id),
      store_id: toNullableNumber(subject.store_id),
      store_name: toNullableString(subject.store_name),
      room_id: toNullableNumber(subject.room_id),
      room_name: toNullableString(subject.room_name),
    },
    payload_json: toObjectPayload(record.payload_json),
    store_health_score: Object.keys(score).length > 0
      ? {
          stat_date: toNullableString(score.stat_date),
          store_id: toNullableNumber(score.store_id),
          total_score: toNullableNumber(score.total_score),
          revenue_score: toNullableNumber(score.revenue_score),
          refund_score: toNullableNumber(score.refund_score),
          device_score: toNullableNumber(score.device_score),
          cleaning_score: toNullableNumber(score.cleaning_score),
          utilization_score: toNullableNumber(score.utilization_score),
          payload_json: toObjectPayload(score.payload_json),
        }
      : null,
    related_device_work_items: asArray(record.related_device_work_items).map((item) => asRecord(item) ?? {}),
    room_summary: asRecord(record.room_summary),
  };
}

function normalizeHealthListItem(value: unknown): StoreHealthListItem {
  const record = asRecord(value) ?? {};
  return {
    stat_date: toStringValue(record.stat_date, ''),
    store_id: toNumberValue(record.store_id),
    store_name: toStringValue(record.store_name, '门店'),
    franchisee_id: toNullableNumber(record.franchisee_id),
    franchisee_name: toNullableString(record.franchisee_name),
    total_score: toNumberValue(record.total_score),
    revenue_score: toNumberValue(record.revenue_score),
    refund_score: toNumberValue(record.refund_score),
    device_score: toNumberValue(record.device_score),
    cleaning_score: toNumberValue(record.cleaning_score),
    utilization_score: toNumberValue(record.utilization_score),
    risk_level: toNullableString(record.risk_level),
    payload_json: toObjectPayload(record.payload_json),
    jump_links: normalizeJumpLinks(record.jump_links),
  };
}

function normalizeHealthListPayload(payload: unknown): StoreHealthListResponse {
  const record = asRecord(payload) ?? {};
  const meta = asRecord(record.meta) ?? {};
  const summary = asRecord(record.score_summary) ?? {};

  return {
    items: asArray(record.items).map(normalizeHealthListItem),
    meta: {
      page: toNullableNumber(meta.page) ?? 1,
      page_size: toNullableNumber(meta.page_size) ?? 20,
      total: toNullableNumber(meta.total) ?? 0,
      total_pages: toNullableNumber(meta.total_pages) ?? 0,
    },
    score_summary: {
      average_score: toNullableNumber(summary.average_score),
      healthy_count: toNullableNumber(summary.healthy_count),
      attention_count: toNullableNumber(summary.attention_count),
      risk_count: toNullableNumber(summary.risk_count),
      total: toNullableNumber(summary.total),
    },
  };
}

export const adminAnalysisApi = {
  getOverview(params: DataCenterOverviewQuery = {}) {
    return http
      .get<unknown>('/analysis/overview', {
        params,
      })
      .then(normalizeOverviewPayload);
  },

  listAlerts(params: DataCenterAlertFilterModel = {}) {
    return http
      .get<unknown>('/analysis/alerts', {
        params,
      })
      .then(normalizeAlertListPayload);
  },

  getAlertDetail(alertId: number | string) {
    return http
      .get<unknown>(`/analysis/alerts/${encodeURIComponent(String(alertId))}`)
      .then(normalizeAlertDetailPayload);
  },

  listStoreHealth(params: StoreHealthListFilterModel = {}) {
    return http
      .get<unknown>('/analysis/health/stores', {
        params,
      })
      .then(normalizeHealthListPayload);
  },
};

export default adminAnalysisApi;
