import { defineStore } from 'pinia';
import { merchantOrderApi, statisticApi, storeApi, type Store } from '@/api';
import type { RevenueSummaryCard, StatisticChartDTO } from '@/types';
import { toRevenueSummaryCards, toStatisticCharts } from '@/types';
import { formatOrderMoney, getOrderStatusText } from '@/api';
import { readNumberValue, readStringValue, stringifyId } from '@/utils/formatters';

type StatisticPreset = 'today' | 'yesterday' | 'this-week' | 'this-month';

interface StatisticRankingRow {
  key: string;
  name: string;
  valueText: string;
  detailText: string;
}

interface StatisticOrderStatusRow {
  key: string;
  label: string;
  count: number;
  valueText: string;
}

interface StatisticDateRange {
  startDate: string;
  endDate: string;
}

interface StatisticState {
  storeId: string;
  selectedPreset: StatisticPreset;
  startDate: string;
  endDate: string;
  summaryCards: RevenueSummaryCard[];
  charts: StatisticChartDTO[];
  rankingRows: StatisticRankingRow[];
  orderStatusRows: StatisticOrderStatusRow[];
  loading: boolean;
  error: string;
  lastLoadedAt: string;
}

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

function formatDate(value: Date): string {
  return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}`;
}

function startOfWeek(value: Date): Date {
  const date = new Date(value);
  const day = date.getDay() || 7;
  date.setDate(date.getDate() - day + 1);
  return date;
}

function startOfMonth(value: Date): Date {
  return new Date(value.getFullYear(), value.getMonth(), 1);
}

function subtractDays(value: Date, days: number): Date {
  const date = new Date(value);
  date.setDate(date.getDate() - days);
  return date;
}

function resolvePresetRange(preset: StatisticPreset): StatisticDateRange {
  const today = new Date();

  if (preset === 'yesterday') {
    const yesterday = subtractDays(today, 1);
    return {
      startDate: formatDate(yesterday),
      endDate: formatDate(yesterday),
    };
  }

  if (preset === 'this-week') {
    return {
      startDate: formatDate(startOfWeek(today)),
      endDate: formatDate(today),
    };
  }

  if (preset === 'this-month') {
    return {
      startDate: formatDate(startOfMonth(today)),
      endDate: formatDate(today),
    };
  }

  return {
    startDate: formatDate(today),
    endDate: formatDate(today),
  };
}

function readRankingItems(payload: Record<string, unknown>): Array<Record<string, unknown>> {
  if (Array.isArray(payload.rooms)) {
    return payload.rooms as Array<Record<string, unknown>>;
  }
  if (Array.isArray(payload.items)) {
    return payload.items as Array<Record<string, unknown>>;
  }
  if (Array.isArray(payload.roomList)) {
    return payload.roomList as Array<Record<string, unknown>>;
  }
  return [];
}

function getDashboardTotal(dashboard: Record<string, unknown>): number {
  return readNumberValue(
    dashboard.revenueAmount
    ?? dashboard.revenue_amount
    ?? dashboard.totalPayMoney
    ?? dashboard.total_pay_money
    ?? dashboard.totalMoney
    ?? dashboard.total_money
    ?? dashboard.business_total,
  );
}

function getOrderCount(dashboard: Record<string, unknown>): number {
  return readNumberValue(
    dashboard.orderCount
    ?? dashboard.order_count
    ?? dashboard.totalOrderNum
    ?? dashboard.total_order_num
    ?? dashboard.consumeCount,
  );
}

function getWithdrawTotal(summary: Record<string, unknown>, totals: Record<string, unknown>): number {
  return readNumberValue(
    summary.total_withdraw_money
    ?? summary.totalWithdrawMoney
    ?? totals.total_withdraw_money
    ?? totals.totalWithdrawMoney
    ?? totals.withdraw_total,
  );
}

function getRevenueTotal(summary: Record<string, unknown>, totals: Record<string, unknown>): number {
  return readNumberValue(
    summary.total_money
    ?? summary.totalMoney
    ?? summary.turnover
    ?? totals.total_pay_money
    ?? totals.totalPayMoney
    ?? totals.total_com_money,
  );
}

function buildSummaryCards(
  dashboard: Record<string, unknown>,
  summary: Record<string, unknown>,
  totals: Record<string, unknown>,
  totalStoreCount: number,
): RevenueSummaryCard[] {
  const dashboardCards = toRevenueSummaryCards(
    totalStoreCount,
    readNumberValue(dashboard.total),
    readNumberValue(dashboard.pendingCount),
    dashboard as never,
  );
  const revenueTotal = getRevenueTotal(summary, totals);
  const withdrawTotal = getWithdrawTotal(summary, totals);
  const businessTotal = getDashboardTotal(dashboard) || revenueTotal;
  const totalOrders = getOrderCount(dashboard);

  return dashboardCards.map((card) => {
    if (card.key === 'revenue') {
      return {
        ...card,
        value: formatOrderMoney(businessTotal),
        subtitle: '按当前门店和时间范围汇总营收',
        trend: `累计提现 ${formatOrderMoney(withdrawTotal)}`,
      };
    }

    if (card.key === 'orders') {
      return {
        ...card,
        value: String(totalOrders),
        subtitle: '当前时间范围内订单总量',
        trend: `${totalStoreCount} 家可见门店`,
      };
    }

    if (card.key === 'pending') {
      return {
        ...card,
        subtitle: '待支付、待清洁和待跟进提醒',
        trend: `累计收益 ${formatOrderMoney(revenueTotal)}`,
      };
    }

    return card;
  });
}

function buildOrderStatusRows(orders: Array<Record<string, unknown>>): StatisticOrderStatusRow[] {
  const counter = new Map<string, number>();

  orders.forEach((item) => {
    const status = readStringValue(item.status, 'UNKNOWN').toUpperCase();
    counter.set(status, (counter.get(status) || 0) + 1);
  });

  return Array.from(counter.entries())
    .sort((a, b) => b[1] - a[1])
    .map(([status, count]) => ({
      key: status,
      label: getOrderStatusText(status),
      count,
      valueText: `${count} 单`,
    }));
}

function buildStoreRankingRows(
  visibleStores: Store[],
  dashboards: Array<Record<string, unknown>>,
  selectedStoreId: string,
): StatisticRankingRow[] {
  const rows = visibleStores.map((store, index) => {
    const storeId = stringifyId(store.storeId ?? store.store_id ?? store.id);
    const dashboard = dashboards[index] || {};
    const amount = getDashboardTotal(dashboard);
    const orderCount = getOrderCount(dashboard);
    const pendingCount = readNumberValue(dashboard.pendingCount ?? dashboard.pending_count);

    return {
      key: storeId || `store_${index}`,
      name: store.storeName || store.store_name || `门店 ${index + 1}`,
      valueText: formatOrderMoney(amount),
      detailText: [orderCount > 0 ? `${orderCount} 单` : '0 单', pendingCount > 0 ? `待处理 ${pendingCount}` : '待处理 0']
        .join(' / '),
      isCurrent: storeId === selectedStoreId,
      amount,
    };
  });

  return rows
    .sort((a, b) => b.amount - a.amount)
    .map(({ isCurrent, amount, ...item }) => ({
      ...item,
      name: isCurrent ? `${item.name}（当前）` : item.name,
    }));
}

function nowIso(): string {
  return new Date().toISOString();
}

export const useStatisticStateStore = defineStore('merchant-statistic-state', {
  state: (): StatisticState => {
    const range = resolvePresetRange('today');

    return {
      storeId: '',
      selectedPreset: 'today',
      startDate: range.startDate,
      endDate: range.endDate,
      summaryCards: [],
      charts: [],
      rankingRows: [],
      orderStatusRows: [],
      loading: false,
      error: '',
      lastLoadedAt: '',
    };
  },
  getters: {
    rangeText(state): string {
      return state.startDate === state.endDate ? state.startDate : `${state.startDate} 至 ${state.endDate}`;
    },
  },
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
    },
    setPreset(preset: StatisticPreset) {
      this.selectedPreset = preset;
      const range = resolvePresetRange(preset);
      this.startDate = range.startDate;
      this.endDate = range.endDate;
    },
    setDateRange(startDate: string, endDate: string) {
      this.startDate = startDate;
      this.endDate = endDate;
    },
    async loadStatisticBundle(visibleStores: Store[] = []): Promise<void> {
      if (!this.storeId) {
        this.summaryCards = [];
        this.charts = [];
        this.rankingRows = [];
        this.orderStatusRows = [];
        return;
      }

      this.loading = true;
      this.error = '';
      try {
        const query = {
          store_id: this.storeId,
          start_date: this.startDate,
          end_date: this.endDate,
        };

        const [dashboard, totals, daily, summary, roomSummary, orders, rankingDashboards] = await Promise.all([
          storeApi.dashboard(this.storeId, { storeId: this.storeId }),
          statisticApi.getIndexTotals({ store_id: this.storeId }, { storeId: this.storeId }),
          statisticApi.reportDaily(query, { storeId: this.storeId }),
          statisticApi.reportDailyDetailSummary(query, { storeId: this.storeId }),
          statisticApi.reportDailyDetailRoomSummary(query, { storeId: this.storeId }),
          merchantOrderApi.list({
            store_id: this.storeId,
            page: 1,
            page_size: 100,
            date_from: this.startDate,
            date_to: this.endDate,
          }),
          Promise.all(
            visibleStores.slice(0, 10).map((store) => {
              const storeId = stringifyId(store.storeId ?? store.store_id ?? store.id);
              if (!storeId) {
                return Promise.resolve({});
              }
              return storeApi.dashboard(storeId, { storeId });
            }),
          ),
        ]);

        this.summaryCards = buildSummaryCards(
          dashboard as Record<string, unknown>,
          summary,
          totals,
          visibleStores.length || 1,
        );
        this.charts = toStatisticCharts(daily, summary, roomSummary, orders.items);
        this.rankingRows = buildStoreRankingRows(visibleStores, rankingDashboards as Array<Record<string, unknown>>, this.storeId);
        this.orderStatusRows = buildOrderStatusRows(orders.items as Array<Record<string, unknown>>);

        if (this.rankingRows.length === 0) {
          this.rankingRows = readRankingItems(roomSummary)
            .slice(0, 10)
            .map((item, index) => ({
              key: String(item.id || item.room_id || `rank_${index}`),
              name: String(item.room_name || item.carport_name || item.store_name || `房间 ${index + 1}`),
              valueText: formatOrderMoney(
                readNumberValue(item.amount ?? item.total ?? item.money, 0),
              ),
              detailText: `${String(item.order_count || 0)} 单`,
            }));
        }

        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : '统计数据加载失败';
      } finally {
        this.loading = false;
      }
    },
  },
});
