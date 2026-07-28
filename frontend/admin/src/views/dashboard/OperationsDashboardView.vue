<script setup lang="ts">
import { ArrowRightBold, CreditCard, Document, Money, RefreshRight, Shop, Tickets } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import adminDashboardApi from '@/api/dashboard';
import adminFranchiseeApi from '@/api/franchisees';
import adminStoreApi from '@/api/stores';
import DashboardAlertCard from '@/components/dashboard/DashboardAlertCard.vue';
import DashboardBarTrendChart from '@/components/dashboard/DashboardBarTrendChart.vue';
import DashboardDonutChart from '@/components/dashboard/DashboardDonutChart.vue';
import type {
  AdminDashboardAlertItem,
  AdminDashboardAlertsResponse,
  AdminDashboardHomeQuery,
  AdminDashboardHomeSnapshot,
  AdminDashboardMetricCard,
  AdminDashboardOrderTrendResponse,
  AdminDashboardOverviewResponse,
  AdminDashboardRevenueTrendResponse,
} from '@/api/types/dashboard';
import type { FranchiseeSummary } from '@/api/types/franchisee';
import type { StoreSummary } from '@/api/types/store';

type EntryLink = {
  key: string;
  label: string;
  hint: string;
  icon: unknown;
  route: {
    name: string;
    query?: Record<string, string>;
  };
};

type ScopeTab = 'all' | 'franchisee' | 'store';
type LoadWarning = { key: string; label: string };

const router = useRouter();
const loading = ref(false);
const tableLoading = ref(false);
const errorMessage = ref('');
const snapshot = ref<AdminDashboardHomeSnapshot | null>(null);
const loadWarnings = ref<LoadWarning[]>([]);
const storeItems = ref<StoreSummary[]>([]);
const franchisees = ref<FranchiseeSummary[]>([]);

const filters = reactive<{
  date: string;
  days: number;
  scopeTab: ScopeTab;
  franchiseeId: number | null;
  storeId: number | null;
}>({
  date: '',
  days: 7,
  scopeTab: 'all',
  franchiseeId: null,
  storeId: null,
});

const copy = {
  title: '运营总控台',
  subtitle: '先看今日经营温度，再顺着风险、排行和高频入口继续下钻。',
  refresh: '刷新数据',
  export: '导出预留',
  createStore: '新建门店',
  tableTitle: '重点门店',
  tableSubtitle: '按当前筛选范围展示门店状态、设备在线和加盟商归属，便于继续进入门店详情。',
  alertsTitle: '风险提醒',
  alertsSubtitle: '异常订单、设备离线、待审核提现和退款积压统一收口到这里。',
  trendTitle: '近 7 日营收趋势',
  trendSubtitle: '按支付成功时间查看最近一周的营收变化。',
  donutTitle: '门店营业分布',
  donutSubtitle: '当前列表内门店的营业、暂停和草稿状态分布。',
  entryTitle: '常用入口',
  entrySubtitle: '直接跳到高频运营页面，不用在侧边菜单里来回翻。',
  lastUpdated: '最近更新',
  loadFailed: '运营首页数据加载失败',
  partialPrefix: '部分模块暂时使用空态：',
  partialSuffix: '。请检查分析日表、接口代理或数据库数据。',
};

const metricHints: Record<string, string> = {
  today_order_count: '按下单时间统计今日订单数。',
  today_revenue_amount: '按支付成功时间统计今日营收。',
  today_refund_amount: '按退款成功时间统计今日退款金额。',
  device_online_rate: '仅统计 active 设备的在线率。',
  pending_refund_count: '当前仍需要继续跟进的退款单数量。',
};

const alertHints: Record<string, string> = {
  exception_orders: '异常订单会直接影响用户体验、房态和后续支付链路。',
  offline_devices: '设备离线会影响门店营业和现场处理效率。',
  pending_review_withdrawals: '提现审核积压会直接影响加盟商资金体验。',
  pending_refunds: '退款积压是用户投诉和售后压力的前置信号。',
};

const quickEntries: EntryLink[] = [
  {
    key: 'orders',
    label: '订单中心',
    hint: '查看订单列表、异常状态和排查入口。',
    icon: Tickets,
    route: { name: 'orders', query: { source: 'dashboard' } },
  },
  {
    key: 'stores',
    label: '门店管理',
    hint: '查看门店列表、详情和基础经营配置。',
    icon: Shop,
    route: { name: 'stores' },
  },
  {
    key: 'withdrawals',
    label: '提现处理',
    hint: '直接带着待审核视角进入财务中心。',
    icon: Money,
    route: { name: 'finance', query: { focus: 'withdrawals', source: 'dashboard' } },
  },
  {
    key: 'refunds',
    label: '退款排查',
    hint: '直达退款相关视图和售后排查入口。',
    icon: CreditCard,
    route: { name: 'finance', query: { focus: 'refunds', source: 'dashboard' } },
  },
];

const summaryCards = computed(() => {
  const source = snapshot.value?.overview.cards ?? [];
  const preferredOrder = ['today_order_count', 'today_revenue_amount', 'device_online_rate', 'pending_refund_count'];

  return preferredOrder
    .map((key) => source.find((item) => item.key === key))
    .filter((item): item is AdminDashboardMetricCard => Boolean(item))
    .map((card) => ({
      ...card,
      label:
        card.key === 'today_order_count'
          ? '今日订单'
          : card.key === 'today_revenue_amount'
            ? '今日营收'
            : card.key === 'device_online_rate'
              ? '设备在线率'
              : '待处理退款',
      hint: metricHints[card.key] || '',
      tone: resolveMetricTone(card),
      displayValue:
        card.key === 'today_revenue_amount' || card.key === 'today_refund_amount'
          ? `￥${card.value}`
          : `${card.value}`,
      displayUnit: card.key === 'today_order_count' || card.key === 'pending_refund_count'
        ? '单'
        : card.unit,
    }));
});

const alertItems = computed(() => snapshot.value?.alerts.items ?? []);
const lastUpdatedText = computed(() => formatDateTime(snapshot.value?.overview.generated_at || ''));

const storeTrendItems = computed(() =>
  (snapshot.value?.revenueTrend.series ?? []).slice(-7).map((item) => ({
    date: item.date,
    value: Number(item.payment_amount || 0),
  })),
);

const storeDistributionSegments = computed(() => {
  const openCount = storeItems.value.filter((item) => item.open_status === 'open').length;
  const pausedCount = storeItems.value.filter((item) => item.open_status !== 'open' && item.status !== 'draft').length;
  const draftCount = storeItems.value.filter((item) => item.status === 'draft').length;

  return [
    { key: 'open', label: '营业中', value: openCount, color: '#0ea5e9' },
    { key: 'paused', label: '暂停营业', value: pausedCount, color: '#8b5cf6' },
    { key: 'draft', label: '草稿 / 筹备', value: draftCount, color: '#f59e0b' },
  ];
});

const filteredStoreOptions = computed(() =>
  storeItems.value.filter((item) => !filters.franchiseeId || item.franchisee_id === filters.franchiseeId),
);

function resolveMetricTone(card: AdminDashboardMetricCard): 'danger' | 'warning' | 'normal' {
  if (card.key === 'pending_refund_count') {
    return Number(card.value) > 0 ? 'danger' : 'normal';
  }

  if (card.key === 'device_online_rate') {
    return Number(card.value) < 95 ? 'warning' : 'normal';
  }

  return 'normal';
}

function formatDateTime(value: string) {
  if (!value) {
    return '--';
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return value;
  }

  return date.toLocaleString('zh-CN', {
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function createEmptyOverview(): AdminDashboardOverviewResponse {
  return {
    generated_at: '',
    scope: {
      date: '',
      start_at: '',
      end_at: '',
      franchisee_id: null,
      store_id: null,
    },
    summary: {
      today_order_count: 0,
      today_revenue_amount: '0.00',
      today_refund_amount: '0.00',
      in_use_room_count: 0,
      idle_room_count: 0,
      wait_clean_room_count: 0,
      device_online_rate: '0.00',
      exception_order_count: 0,
      pending_withdraw_count: 0,
      pending_refund_count: 0,
    },
    cards: [
      { key: 'today_order_count', label: '今日订单', value: 0, unit: '单' },
      { key: 'today_revenue_amount', label: '今日营收', value: '0.00', unit: '元' },
      { key: 'device_online_rate', label: '设备在线率', value: '0.00', unit: '%' },
      { key: 'pending_refund_count', label: '待处理退款', value: 0, unit: '单' },
    ],
  };
}

function createEmptyRevenueTrend(): AdminDashboardRevenueTrendResponse {
  return {
    generated_at: '',
    scope: {
      interval: 'day',
      days: 7,
      start_date: '',
      end_date: '',
    },
    legend: [],
    series: [],
  };
}

function createEmptyOrderTrend(): AdminDashboardOrderTrendResponse {
  return {
    generated_at: '',
    scope: {
      interval: 'day',
      days: 7,
      start_date: '',
      end_date: '',
    },
    legend: [],
    series: [],
  };
}

function createEmptyAlerts(): AdminDashboardAlertsResponse {
  return {
    generated_at: '',
    summary: {
      total_alert_count: 0,
      active_alert_types: 0,
    },
    items: [],
  };
}

function createEmptySnapshot(): AdminDashboardHomeSnapshot {
  return {
    overview: createEmptyOverview(),
    revenueTrend: createEmptyRevenueTrend(),
    orderTrend: createEmptyOrderTrend(),
    alerts: createEmptyAlerts(),
  };
}

function buildDashboardParams(): AdminDashboardHomeQuery {
  return {
    date: filters.date || undefined,
    days: filters.days,
    franchisee_id: filters.scopeTab === 'franchisee' && filters.franchiseeId ? filters.franchiseeId : undefined,
    store_id: filters.scopeTab === 'store' && filters.storeId ? filters.storeId : undefined,
  };
}

async function loadDashboard() {
  loading.value = true;
  errorMessage.value = '';
  loadWarnings.value = [];

  const fallback = createEmptySnapshot();
  const params = buildDashboardParams();

  try {
    const [overview, revenueTrend, orderTrend, alerts] = await Promise.allSettled([
      adminDashboardApi.getOverview(params),
      adminDashboardApi.getRevenueTrend(params),
      adminDashboardApi.getOrderTrend(params),
      adminDashboardApi.getAlerts(params),
    ]);

    snapshot.value = {
      overview: overview.status === 'fulfilled' ? overview.value : fallback.overview,
      revenueTrend: revenueTrend.status === 'fulfilled' ? revenueTrend.value : fallback.revenueTrend,
      orderTrend: orderTrend.status === 'fulfilled' ? orderTrend.value : fallback.orderTrend,
      alerts: alerts.status === 'fulfilled' ? alerts.value : fallback.alerts,
    };

    const warnings: LoadWarning[] = [];
    if (overview.status === 'rejected') warnings.push({ key: 'overview', label: '概览卡片' });
    if (revenueTrend.status === 'rejected') warnings.push({ key: 'trend', label: '营收趋势' });
    if (orderTrend.status === 'rejected') warnings.push({ key: 'order-trend', label: '订单趋势' });
    if (alerts.status === 'rejected') warnings.push({ key: 'alerts', label: '风险提醒' });
    loadWarnings.value = warnings;

    if (warnings.length > 0) {
      errorMessage.value = `${copy.partialPrefix}${warnings.map((item) => item.label).join('、')}${copy.partialSuffix}`;
      ElMessage.warning(errorMessage.value);
    }
  } catch (error) {
    snapshot.value = fallback;
    errorMessage.value = error instanceof Error ? error.message : copy.loadFailed;
    ElMessage.error(errorMessage.value);
  } finally {
    loading.value = false;
  }
}

async function loadStores() {
  tableLoading.value = true;

  try {
    const [storeResponse, franchiseeResponse] = await Promise.all([
      adminStoreApi.list({
        page: 1,
        page_size: 20,
        franchisee_id: filters.scopeTab !== 'all' && filters.franchiseeId ? filters.franchiseeId : undefined,
      }),
      adminFranchiseeApi.list({ page: 1, page_size: 100 }),
    ]);

    storeItems.value = storeResponse.items;
    franchisees.value = franchiseeResponse.items;
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : '门店列表加载失败');
  } finally {
    tableLoading.value = false;
  }
}

function handleRefresh() {
  void Promise.all([loadDashboard(), loadStores()]);
}

function handleSearch() {
  void Promise.all([loadDashboard(), loadStores()]);
}

function handleReset() {
  filters.date = '';
  filters.days = 7;
  filters.scopeTab = 'all';
  filters.franchiseeId = null;
  filters.storeId = null;
  void Promise.all([loadDashboard(), loadStores()]);
}

function goToEntry(entry: EntryLink) {
  void router.push(entry.route);
}

function openCreateStore() {
  void router.push({
    name: 'stores',
    query: {
      mode: 'create',
    },
  });
}

function openStoreDetail(storeId: number) {
  void router.push({
    name: 'stores',
    query: {
      mode: 'detail',
      store_id: String(storeId),
    },
  });
}

function goToAlertDetail(item: AdminDashboardAlertItem) {
  if (item.code === 'exception_orders') {
    void router.push({
      name: 'orders',
      query: { status: 'EXCEPTION', source: 'dashboard' },
    });
    return;
  }

  if (item.code === 'offline_devices') {
    void router.push({
      name: 'device-alert-workbench',
      query: { online_status: 'offline', source: 'dashboard' },
    });
    return;
  }

  void router.push({
    name: 'finance',
    query: {
      focus: item.code === 'pending_review_withdrawals' ? 'withdrawals' : 'refunds',
      source: 'dashboard',
    },
  });
}

function handleExportPlaceholder() {
  ElMessage.info('导出能力本轮先预留入口，待导出任务中心接入后开放。');
}

watch(
  () => filters.scopeTab,
  (value) => {
    if (value === 'all') {
      filters.franchiseeId = null;
      filters.storeId = null;
      return;
    }

    if (value === 'franchisee') {
      filters.storeId = null;
    }
  },
);

watch(
  () => filters.franchiseeId,
  () => {
    if (filters.scopeTab === 'store') {
      filters.storeId = null;
    }
  },
);

onMounted(() => {
  void Promise.all([loadDashboard(), loadStores()]);
});
</script>

<template>
  <div class="page-shell dashboard-page">
    <section class="page-section dashboard-hero">
      <div class="section-heading">
        <div>
          <h2>{{ copy.title }}</h2>
          <p>{{ copy.subtitle }}</p>
        </div>

        <div class="section-actions">
          <span class="status-chip">{{ copy.lastUpdated }} {{ lastUpdatedText }}</span>
          <el-button :icon="Document" @click="handleExportPlaceholder">
            {{ copy.export }}
          </el-button>
          <el-button type="primary" :icon="Shop" @click="openCreateStore">
            {{ copy.createStore }}
          </el-button>
          <el-button type="primary" :icon="RefreshRight" :loading="loading || tableLoading" @click="handleRefresh">
            {{ copy.refresh }}
          </el-button>
        </div>
      </div>

      <div class="content-panel">
        <el-form :inline="true" class="filter-form">
          <el-form-item label="统计日期">
            <el-date-picker
              v-model="filters.date"
              type="date"
              value-format="YYYY-MM-DD"
              placeholder="默认今天"
              style="width: 160px"
            />
          </el-form-item>

          <el-form-item label="趋势天数">
            <el-input-number v-model="filters.days" :min="1" :max="30" />
          </el-form-item>

          <el-form-item label="范围">
            <el-segmented
              v-model="filters.scopeTab"
              :options="[
                { label: '全平台', value: 'all' },
                { label: '加盟商', value: 'franchisee' },
                { label: '单门店', value: 'store' },
              ]"
            />
          </el-form-item>

          <el-form-item v-if="filters.scopeTab !== 'all'" label="加盟商">
            <el-select
              v-model="filters.franchiseeId"
              clearable
              filterable
              placeholder="请选择加盟商"
              style="width: 220px"
            >
              <el-option
                v-for="franchisee in franchisees"
                :key="franchisee.id"
                :label="franchisee.name"
                :value="franchisee.id"
              />
            </el-select>
          </el-form-item>

          <el-form-item v-if="filters.scopeTab === 'store'" label="门店">
            <el-select
              v-model="filters.storeId"
              clearable
              filterable
              placeholder="请选择门店"
              style="width: 220px"
            >
              <el-option
                v-for="store in filteredStoreOptions"
                :key="store.id"
                :label="store.name"
                :value="store.id"
              />
            </el-select>
          </el-form-item>

          <el-form-item>
            <el-button type="primary" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <el-alert
        v-if="errorMessage"
        type="warning"
        :closable="false"
        show-icon
        :title="errorMessage"
      />

      <div v-if="loadWarnings.length > 0" class="dashboard-warning-strip">
        <el-tag v-for="item in loadWarnings" :key="item.key" type="warning">
          {{ item.label }}使用空态
        </el-tag>
      </div>

      <div class="dashboard-metric-grid">
        <article
          v-for="card in summaryCards"
          :key="card.key"
          class="metric-card dashboard-metric-card"
          :class="`dashboard-metric-card--${card.tone}`"
        >
          <div class="dashboard-metric-card__icon" :class="`dashboard-metric-card__icon--${card.tone}`">
            <el-icon>
              <component :is="card.key === 'today_order_count' ? Tickets : card.key === 'today_revenue_amount' ? Money : card.key === 'device_online_rate' ? Shop : CreditCard" />
            </el-icon>
          </div>
          <span class="metric-card__label">{{ card.label }}</span>
          <div class="dashboard-metric-card__value">
            <strong class="metric-card__value">{{ card.displayValue }}</strong>
            <span class="dashboard-metric-card__unit">{{ card.displayUnit }}</span>
          </div>
          <span class="metric-card__hint">{{ card.hint || metricHints[card.key] }}</span>
        </article>
      </div>
    </section>

    <section class="page-section dashboard-main-grid">
      <div class="dashboard-main-column">
        <div class="content-panel dashboard-table-panel">
          <div class="dashboard-table-head">
            <div>
              <h3>{{ copy.tableTitle }}</h3>
              <p>{{ copy.tableSubtitle }}</p>
            </div>
          </div>

          <el-table :data="storeItems" border stripe v-loading="tableLoading" empty-text="暂无门店数据">
            <el-table-column label="门店信息" min-width="260">
              <template #default="{ row }">
                <div class="dashboard-store-cell">
                  <span class="dashboard-store-cell__avatar">{{ row.name.slice(0, 1) }}</span>
                  <div class="dashboard-store-cell__meta">
                    <strong>{{ row.name }}</strong>
                    <span>{{ row.city || '未填写城市' }} {{ row.district || '' }}</span>
                  </div>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="状态" min-width="120">
              <template #default="{ row }">
                <el-tag :type="row.open_status === 'open' ? 'success' : row.status === 'draft' ? 'warning' : 'info'">
                  {{ row.status === 'draft' ? '草稿 / 筹备' : row.open_status === 'open' ? '营业中' : '暂停营业' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="设备在线" min-width="120">
              <template #default="{ row }">{{ row.online_device_count }}/{{ row.device_count }}</template>
            </el-table-column>
            <el-table-column label="加盟商" min-width="160">
              <template #default="{ row }">{{ row.franchisee_name || '--' }}</template>
            </el-table-column>
            <el-table-column label="操作" min-width="100">
              <template #default="{ row }">
                <el-button text type="primary" :icon="ArrowRightBold" @click="openStoreDetail(row.id)">
                  查看
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </div>

        <div class="content-panel">
          <DashboardBarTrendChart
            :title="copy.trendTitle"
            :subtitle="copy.trendSubtitle"
            :items="storeTrendItems"
            value-prefix="￥"
          />
        </div>
      </div>

      <div class="dashboard-side-column">
        <div class="content-panel">
          <DashboardDonutChart
            :title="copy.donutTitle"
            :subtitle="copy.donutSubtitle"
            :segments="storeDistributionSegments"
            center-label="门店"
          />
        </div>

        <div class="content-panel">
          <div class="dashboard-entry-head">
            <div>
              <h3>{{ copy.entryTitle }}</h3>
              <p>{{ copy.entrySubtitle }}</p>
            </div>
          </div>

          <div class="dashboard-entry-grid">
            <button
              v-for="entry in quickEntries"
              :key="entry.key"
              type="button"
              class="dashboard-entry"
              @click="goToEntry(entry)"
            >
              <span class="dashboard-entry__icon">
                <el-icon><component :is="entry.icon" /></el-icon>
              </span>
              <span class="dashboard-entry__copy">
                <strong>{{ entry.label }}</strong>
                <span>{{ entry.hint }}</span>
              </span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>{{ copy.alertsTitle }}</h2>
          <p>{{ copy.alertsSubtitle }}</p>
        </div>
      </div>

      <div class="dashboard-alert-grid">
        <DashboardAlertCard
          v-for="item in alertItems"
          :key="item.code"
          :item="item"
          :hint="alertHints[item.code] || '首页风险提醒。'"
          @open="goToAlertDetail"
        />
      </div>
    </section>
  </div>
</template>

<style scoped>
.dashboard-page {
  gap: 24px;
}

.dashboard-hero {
  gap: 24px;
}

.dashboard-main-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.9fr);
  gap: 18px;
  align-items: start;
}

.dashboard-main-column,
.dashboard-side-column {
  display: grid;
  gap: 18px;
  min-width: 0;
}

.dashboard-metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.dashboard-metric-card {
  min-height: 190px;
  justify-content: flex-start;
  gap: 14px;
}

.dashboard-metric-card__icon {
  display: grid;
  width: 54px;
  height: 54px;
  place-items: center;
  border-radius: 18px;
  font-size: 22px;
}

.dashboard-metric-card__icon--normal {
  background: rgba(14, 165, 233, 0.12);
  color: #0284c7;
}

.dashboard-metric-card__icon--warning {
  background: rgba(245, 158, 11, 0.16);
  color: #d97706;
}

.dashboard-metric-card__icon--danger {
  background: rgba(239, 68, 68, 0.12);
  color: #dc2626;
}

.dashboard-metric-card__value {
  display: flex;
  align-items: flex-end;
  gap: 8px;
}

.dashboard-metric-card__unit {
  padding-bottom: 4px;
  color: #94a3b8;
  font-size: 13px;
}

.dashboard-warning-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.dashboard-table-panel {
  gap: 18px;
  min-width: 0;
  overflow: hidden;
}

.dashboard-table-head,
.dashboard-entry-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.dashboard-table-head h3,
.dashboard-entry-head h3 {
  margin: 0;
  font-size: 18px;
}

.dashboard-table-head p,
.dashboard-entry-head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.dashboard-store-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.dashboard-store-cell__avatar {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border-radius: 14px;
  background: linear-gradient(135deg, #0ea5e9, #38bdf8);
  color: #fff;
  font-size: 18px;
  font-weight: 700;
}

.dashboard-store-cell__meta {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.dashboard-store-cell__meta strong {
  font-size: 14px;
}

.dashboard-store-cell__meta span {
  color: #94a3b8;
  font-size: 12px;
}

.dashboard-entry-grid {
  display: grid;
  gap: 12px;
}

.dashboard-main-column :deep(.el-table) {
  width: 100%;
}

.dashboard-main-column :deep(.el-table__inner-wrapper) {
  overflow: hidden;
}

.dashboard-main-column :deep(.el-table__body-wrapper),
.dashboard-main-column :deep(.el-table__header-wrapper) {
  width: 100%;
}

.dashboard-main-column :deep(.el-table .cell) {
  word-break: break-word;
}

.dashboard-entry {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  padding: 16px;
  border: 1px solid rgba(191, 219, 254, 0.6);
  border-radius: 16px;
  background: rgba(248, 251, 255, 0.82);
  cursor: pointer;
  text-align: left;
}

.dashboard-entry:hover {
  border-color: rgba(14, 165, 233, 0.35);
  box-shadow: 0 18px 30px rgba(14, 165, 233, 0.1);
}

.dashboard-entry__icon {
  display: grid;
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
  place-items: center;
  border-radius: 14px;
  background: rgba(14, 165, 233, 0.1);
  color: #0284c7;
  font-size: 18px;
}

.dashboard-entry__copy {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
  gap: 5px;
}

.dashboard-entry__copy strong {
  font-size: 15px;
}

.dashboard-entry__copy span {
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

.dashboard-alert-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.filter-form {
  margin-bottom: 0;
}

@media (max-width: 1280px) {
  .dashboard-main-grid,
  .dashboard-metric-grid,
  .dashboard-alert-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dashboard-side-column {
    grid-column: 1 / -1;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .dashboard-main-grid,
  .dashboard-metric-grid,
  .dashboard-alert-grid,
  .dashboard-side-column {
    grid-template-columns: 1fr;
  }

  .dashboard-table-head,
  .dashboard-entry-head {
    flex-direction: column;
  }
}
</style>
