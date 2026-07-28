"use strict";
const common_vendor = require("../common/vendor.js");
const api_storeApi = require("../api/storeApi.js");
const api_merchantOrderApi = require("../api/merchantOrderApi.js");
const api_orderDisplay = require("../api/orderDisplay.js");
const api_statisticApi = require("../api/statisticApi.js");
const types_mappers = require("../types/mappers.js");
const utils_formatters = require("../utils/formatters.js");
function pad(value) {
  return String(value).padStart(2, "0");
}
function formatDate(value) {
  return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}`;
}
function startOfWeek(value) {
  const date = new Date(value);
  const day = date.getDay() || 7;
  date.setDate(date.getDate() - day + 1);
  return date;
}
function startOfMonth(value) {
  return new Date(value.getFullYear(), value.getMonth(), 1);
}
function subtractDays(value, days) {
  const date = new Date(value);
  date.setDate(date.getDate() - days);
  return date;
}
function resolvePresetRange(preset) {
  const today = /* @__PURE__ */ new Date();
  if (preset === "yesterday") {
    const yesterday = subtractDays(today, 1);
    return {
      startDate: formatDate(yesterday),
      endDate: formatDate(yesterday)
    };
  }
  if (preset === "this-week") {
    return {
      startDate: formatDate(startOfWeek(today)),
      endDate: formatDate(today)
    };
  }
  if (preset === "this-month") {
    return {
      startDate: formatDate(startOfMonth(today)),
      endDate: formatDate(today)
    };
  }
  return {
    startDate: formatDate(today),
    endDate: formatDate(today)
  };
}
function readRankingItems(payload) {
  if (Array.isArray(payload.rooms)) {
    return payload.rooms;
  }
  if (Array.isArray(payload.items)) {
    return payload.items;
  }
  if (Array.isArray(payload.roomList)) {
    return payload.roomList;
  }
  return [];
}
function getDashboardTotal(dashboard) {
  return utils_formatters.readNumberValue(
    dashboard.revenueAmount ?? dashboard.revenue_amount ?? dashboard.totalPayMoney ?? dashboard.total_pay_money ?? dashboard.totalMoney ?? dashboard.total_money ?? dashboard.business_total
  );
}
function getOrderCount(dashboard) {
  return utils_formatters.readNumberValue(
    dashboard.orderCount ?? dashboard.order_count ?? dashboard.totalOrderNum ?? dashboard.total_order_num ?? dashboard.consumeCount
  );
}
function getWithdrawTotal(summary, totals) {
  return utils_formatters.readNumberValue(
    summary.total_withdraw_money ?? summary.totalWithdrawMoney ?? totals.total_withdraw_money ?? totals.totalWithdrawMoney ?? totals.withdraw_total
  );
}
function getRevenueTotal(summary, totals) {
  return utils_formatters.readNumberValue(
    summary.total_money ?? summary.totalMoney ?? summary.turnover ?? totals.total_pay_money ?? totals.totalPayMoney ?? totals.total_com_money
  );
}
function buildSummaryCards(dashboard, summary, totals, totalStoreCount) {
  const dashboardCards = types_mappers.toRevenueSummaryCards(
    totalStoreCount,
    utils_formatters.readNumberValue(dashboard.total),
    utils_formatters.readNumberValue(dashboard.pendingCount),
    dashboard
  );
  const revenueTotal = getRevenueTotal(summary, totals);
  const withdrawTotal = getWithdrawTotal(summary, totals);
  const businessTotal = getDashboardTotal(dashboard) || revenueTotal;
  const totalOrders = getOrderCount(dashboard);
  return dashboardCards.map((card) => {
    if (card.key === "revenue") {
      return {
        ...card,
        value: api_orderDisplay.formatOrderMoney(businessTotal),
        subtitle: "按当前门店和时间范围汇总营收",
        trend: `累计提现 ${api_orderDisplay.formatOrderMoney(withdrawTotal)}`
      };
    }
    if (card.key === "orders") {
      return {
        ...card,
        value: String(totalOrders),
        subtitle: "当前时间范围内订单总量",
        trend: `${totalStoreCount} 家可见门店`
      };
    }
    if (card.key === "pending") {
      return {
        ...card,
        subtitle: "待支付、待清洁和待跟进提醒",
        trend: `累计收益 ${api_orderDisplay.formatOrderMoney(revenueTotal)}`
      };
    }
    return card;
  });
}
function buildOrderStatusRows(orders) {
  const counter = /* @__PURE__ */ new Map();
  orders.forEach((item) => {
    const status = utils_formatters.readStringValue(item.status, "UNKNOWN").toUpperCase();
    counter.set(status, (counter.get(status) || 0) + 1);
  });
  return Array.from(counter.entries()).sort((a, b) => b[1] - a[1]).map(([status, count]) => ({
    key: status,
    label: api_orderDisplay.getOrderStatusText(status),
    count,
    valueText: `${count} 单`
  }));
}
function buildStoreRankingRows(visibleStores, dashboards, selectedStoreId) {
  const rows = visibleStores.map((store, index) => {
    const storeId = utils_formatters.stringifyId(store.storeId ?? store.store_id ?? store.id);
    const dashboard = dashboards[index] || {};
    const amount = getDashboardTotal(dashboard);
    const orderCount = getOrderCount(dashboard);
    const pendingCount = utils_formatters.readNumberValue(dashboard.pendingCount ?? dashboard.pending_count);
    return {
      key: storeId || `store_${index}`,
      name: store.storeName || store.store_name || `门店 ${index + 1}`,
      valueText: api_orderDisplay.formatOrderMoney(amount),
      detailText: [orderCount > 0 ? `${orderCount} 单` : "0 单", pendingCount > 0 ? `待处理 ${pendingCount}` : "待处理 0"].join(" / "),
      isCurrent: storeId === selectedStoreId,
      amount
    };
  });
  return rows.sort((a, b) => b.amount - a.amount).map(({ isCurrent, amount, ...item }) => ({
    ...item,
    name: isCurrent ? `${item.name}（当前）` : item.name
  }));
}
function nowIso() {
  return (/* @__PURE__ */ new Date()).toISOString();
}
const useStatisticStateStore = common_vendor.defineStore("merchant-statistic-state", {
  state: () => {
    const range = resolvePresetRange("today");
    return {
      storeId: "",
      selectedPreset: "today",
      startDate: range.startDate,
      endDate: range.endDate,
      summaryCards: [],
      charts: [],
      rankingRows: [],
      orderStatusRows: [],
      loading: false,
      error: "",
      lastLoadedAt: ""
    };
  },
  getters: {
    rangeText(state) {
      return state.startDate === state.endDate ? state.startDate : `${state.startDate} 至 ${state.endDate}`;
    }
  },
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
    },
    setPreset(preset) {
      this.selectedPreset = preset;
      const range = resolvePresetRange(preset);
      this.startDate = range.startDate;
      this.endDate = range.endDate;
    },
    setDateRange(startDate, endDate) {
      this.startDate = startDate;
      this.endDate = endDate;
    },
    async loadStatisticBundle(visibleStores = []) {
      if (!this.storeId) {
        this.summaryCards = [];
        this.charts = [];
        this.rankingRows = [];
        this.orderStatusRows = [];
        return;
      }
      this.loading = true;
      this.error = "";
      try {
        const query = {
          store_id: this.storeId,
          start_date: this.startDate,
          end_date: this.endDate
        };
        const [dashboard, totals, daily, summary, roomSummary, orders, rankingDashboards] = await Promise.all([
          api_storeApi.storeApi.dashboard(this.storeId, { storeId: this.storeId }),
          api_statisticApi.statisticApi.getIndexTotals({ store_id: this.storeId }, { storeId: this.storeId }),
          api_statisticApi.statisticApi.reportDaily(query, { storeId: this.storeId }),
          api_statisticApi.statisticApi.reportDailyDetailSummary(query, { storeId: this.storeId }),
          api_statisticApi.statisticApi.reportDailyDetailRoomSummary(query, { storeId: this.storeId }),
          api_merchantOrderApi.merchantOrderApi.list({
            store_id: this.storeId,
            page: 1,
            page_size: 100,
            date_from: this.startDate,
            date_to: this.endDate
          }),
          Promise.all(
            visibleStores.slice(0, 10).map((store) => {
              const storeId = utils_formatters.stringifyId(store.storeId ?? store.store_id ?? store.id);
              if (!storeId) {
                return Promise.resolve({});
              }
              return api_storeApi.storeApi.dashboard(storeId, { storeId });
            })
          )
        ]);
        this.summaryCards = buildSummaryCards(
          dashboard,
          summary,
          totals,
          visibleStores.length || 1
        );
        this.charts = types_mappers.toStatisticCharts(daily, summary, roomSummary, orders.items);
        this.rankingRows = buildStoreRankingRows(visibleStores, rankingDashboards, this.storeId);
        this.orderStatusRows = buildOrderStatusRows(orders.items);
        if (this.rankingRows.length === 0) {
          this.rankingRows = readRankingItems(roomSummary).slice(0, 10).map((item, index) => ({
            key: String(item.id || item.room_id || `rank_${index}`),
            name: String(item.room_name || item.carport_name || item.store_name || `房间 ${index + 1}`),
            valueText: api_orderDisplay.formatOrderMoney(
              utils_formatters.readNumberValue(item.amount ?? item.total ?? item.money, 0)
            ),
            detailText: `${String(item.order_count || 0)} 单`
          }));
        }
        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : "统计数据加载失败";
      } finally {
        this.loading = false;
      }
    }
  }
});
exports.useStatisticStateStore = useStatisticStateStore;
