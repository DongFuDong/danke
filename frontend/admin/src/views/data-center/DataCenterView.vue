<script setup lang="ts">
import { ArrowRightBold, RefreshRight, Search, View } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import DashboardDonutChart from '@/components/dashboard/DashboardDonutChart.vue';
import DashboardTrendChart from '@/components/dashboard/DashboardTrendChart.vue';
import AnalysisStatusTag from '@/components/data-center/AnalysisStatusTag.vue';
import DataCenterMetricCardGrid from '@/components/data-center/DataCenterMetricCardGrid.vue';
import HealthScoreBadge from '@/components/data-center/HealthScoreBadge.vue';
import HotPeriodBarList from '@/components/data-center/HotPeriodBarList.vue';
import RankingTableCard from '@/components/data-center/RankingTableCard.vue';
import adminDataCenterApi from '@/api/dataCenter';
import adminFranchiseeApi from '@/api/franchisees';
import adminStoreApi from '@/api/stores';
import type {
  DataCenterAlertDetailResponse,
  DataCenterAlertFilterModel,
  DataCenterAlertListItem,
  DataCenterAlertListResponse,
  DataCenterFranchiseeRankingItem,
  DataCenterJumpLink,
  DataCenterJumpQuery,
  DataCenterOverviewQuery,
  DataCenterOverviewResponse,
  DataCenterStoreRankingItem,
  StoreHealthListFilterModel,
  StoreHealthListItem,
  StoreHealthListResponse,
} from '@/api/types/dataCenter';
import type { FranchiseeSummary } from '@/api/types/franchisee';
import type { StoreSummary } from '@/api/types/store';

type DataCenterTab = 'overview' | 'alerts' | 'health';

const route = useRoute();
const router = useRouter();

const overviewLoading = ref(false);
const alertsLoading = ref(false);
const healthLoading = ref(false);
const optionLoading = ref(false);
const alertDetailLoading = ref(false);
const optionsLoaded = ref(false);

const overviewError = ref('');
const alertsError = ref('');
const healthError = ref('');

const overview = ref<DataCenterOverviewResponse | null>(null);
const alertDetailVisible = ref(false);
const alertDetail = ref<DataCenterAlertDetailResponse | null>(null);

const alerts = ref<DataCenterAlertListResponse>({
  items: [],
  meta: { page: 1, page_size: 20, total: 0, total_pages: 0 },
  status_summary: { total: 0, pending: 0, ignored: 0, recovered: 0 },
});

const health = ref<StoreHealthListResponse>({
  items: [],
  meta: { page: 1, page_size: 20, total: 0, total_pages: 0 },
  score_summary: {},
});

const franchisees = ref<FranchiseeSummary[]>([]);
const stores = ref<StoreSummary[]>([]);

const overviewFilters = reactive<Required<Pick<DataCenterOverviewQuery, 'days'>> & Omit<DataCenterOverviewQuery, 'days'>>({
  stat_date: '',
  days: 7,
  franchisee_id: null,
  store_id: null,
});

const alertFilters = reactive<Required<Pick<DataCenterAlertFilterModel, 'page' | 'page_size'>> & Omit<DataCenterAlertFilterModel, 'page' | 'page_size'>>({
  status: '',
  rule_code: '',
  severity: '',
  store_id: '',
  subject_type: '',
  date_from: '',
  date_to: '',
  page: 1,
  page_size: 20,
});

const healthFilters = reactive<Required<Pick<StoreHealthListFilterModel, 'page' | 'page_size'>> & Omit<StoreHealthListFilterModel, 'page' | 'page_size'>>({
  stat_date: '',
  franchisee_id: '',
  store_id: '',
  score_min: '',
  score_max: '',
  page: 1,
  page_size: 20,
});

const activeTab = computed<DataCenterTab>(() => {
  const raw = route.query.tab;
  const value = Array.isArray(raw) ? raw[0] : raw;
  return value === 'alerts' || value === 'health' ? value : 'overview';
});

const revenueLines = [
  { key: 'payment_amount', label: '支付营收', color: '#0ea5e9' },
  { key: 'refund_amount', label: '退款金额', color: '#f97316' },
  { key: 'net_amount', label: '净营收', color: '#22c55e' },
];

const orderLines = [
  { key: 'created_orders', label: '下单数', color: '#0ea5e9' },
  { key: 'paid_orders', label: '支付成功', color: '#8b5cf6' },
  { key: 'exception_orders', label: '异常订单', color: '#ef4444' },
];

const overviewMetrics = computed(() => {
  if (!overview.value) {
    return [
      { key: 'utilization', label: '房间使用率', value: '--', hint: '等待总览数据返回' },
      { key: 'refund-rate', label: '退款率', value: '--', hint: '等待总览数据返回' },
      { key: 'device-online', label: '设备在线率', value: '--', hint: '等待总览数据返回' },
      { key: 'reservation-conversion', label: '预约转化率', value: '--', hint: '等待总览数据返回' },
    ];
  }

  return [
    {
      key: 'utilization',
      label: '房间使用率',
      value: toPercent(overview.value.room_utilization.average_rate),
      hint: `低使用率门店 ${overview.value.room_utilization.low_utilization_store_count ?? 0} 家`,
      tone: rateTone(overview.value.room_utilization.average_rate, 0.2, 0.1),
    },
    {
      key: 'refund-rate',
      label: '退款率',
      value: toPercent(overview.value.refund_rate.refund_rate),
      hint: `退款订单 ${overview.value.refund_rate.refund_order_count ?? 0} 单`,
      tone: inverseRateTone(overview.value.refund_rate.refund_rate, 0.08, 0.15),
    },
    {
      key: 'device-online',
      label: '设备在线率',
      value: toPercent(overview.value.device_online_rate.online_rate),
      hint: `离线设备 ${overview.value.device_online_rate.offline_device_count ?? 0} 台`,
      tone: rateTone(overview.value.device_online_rate.online_rate, 0.95, 0.85),
    },
    {
      key: 'reservation-conversion',
      label: '预约转化率',
      value: toPercent(overview.value.reservation_conversion.conversion_rate),
      hint: `预约 ${overview.value.reservation_conversion.reservation_count ?? 0} 条，转单 ${overview.value.reservation_conversion.converted_count ?? 0} 条`,
      tone: rateTone(overview.value.reservation_conversion.conversion_rate, 0.55, 0.35),
    },
  ];
});

const paymentMixSegments = computed(() =>
  (overview.value?.payment_channel_mix.items ?? []).map((item, index) => ({
    key: item.key,
    label: item.label,
    value: item.value,
    color: ['#0ea5e9', '#8b5cf6', '#22c55e', '#f59e0b', '#ef4444'][index % 5],
  })),
);

const glossaryItems = computed(() => overview.value?.metric_glossary ?? []);

const alertSummaryCards = computed(() => ([
  {
    key: 'total',
    label: '告警总数',
    value: alerts.value.status_summary.total,
    hint: '当前筛选条件下的告警总量',
  },
  {
    key: 'pending',
    label: '待处理',
    value: alerts.value.status_summary.pending,
    hint: '仍需要继续跟进的告警',
    tone: 'danger' as const,
  },
  {
    key: 'ignored',
    label: '已忽略',
    value: alerts.value.status_summary.ignored,
    hint: '已被人工忽略',
    tone: 'warning' as const,
  },
  {
    key: 'recovered',
    label: '已恢复',
    value: alerts.value.status_summary.recovered,
    hint: '已自动或人工恢复',
  },
]));

const healthSummaryCards = computed(() => ([
  {
    key: 'average',
    label: '平均分',
    value: health.value.score_summary.average_score ?? '--',
    hint: '当前筛选门店的平均健康分',
  },
  {
    key: 'healthy',
    label: '健康门店',
    value: health.value.score_summary.healthy_count ?? 0,
    hint: '低风险经营门店数',
  },
  {
    key: 'attention',
    label: '重点关注',
    value: health.value.score_summary.attention_count ?? 0,
    hint: '需要持续跟进的门店',
    tone: 'warning' as const,
  },
  {
    key: 'risk',
    label: '风险门店',
    value: health.value.score_summary.risk_count ?? 0,
    hint: '高风险门店数',
    tone: 'danger' as const,
  },
]));

function setTab(tab: DataCenterTab) {
  void router.replace({
    name: 'data-center',
    query: {
      ...route.query,
      tab,
    },
  });
}

function handleTabChange(value: string | number | boolean) {
  setTab(String(value) as DataCenterTab);
}

function normalizeText(value: unknown): string | undefined {
  if (typeof value !== 'string') {
    return undefined;
  }

  const trimmed = value.trim();
  return trimmed === '' ? undefined : trimmed;
}

function normalizeNumber(value: number | string | '' | null | undefined): number | undefined {
  if (value === '' || value === null || value === undefined) {
    return undefined;
  }

  const parsed = typeof value === 'number' ? value : Number(value);
  return Number.isFinite(parsed) ? parsed : undefined;
}

function toPercent(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '--';
  }

  const numeric = typeof value === 'number' ? value : Number(value);
  if (!Number.isFinite(numeric)) {
    return '--';
  }

  const normalized = numeric <= 1 ? numeric * 100 : numeric;
  return `${normalized.toFixed(2)}%`;
}

function toScore(value: number | string | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '--';
  }

  const numeric = typeof value === 'number' ? value : Number(value);
  return Number.isFinite(numeric) ? numeric.toFixed(1) : '--';
}

function rateTone(value: string | number | null | undefined, warningThreshold: number, dangerThreshold: number) {
  const numeric = typeof value === 'number' ? value : Number(value);
  if (!Number.isFinite(numeric)) {
    return 'normal' as const;
  }

  if (numeric < dangerThreshold) {
    return 'danger' as const;
  }

  if (numeric < warningThreshold) {
    return 'warning' as const;
  }

  return 'normal' as const;
}

function inverseRateTone(value: string | number | null | undefined, warningThreshold: number, dangerThreshold: number) {
  const numeric = typeof value === 'number' ? value : Number(value);
  if (!Number.isFinite(numeric)) {
    return 'normal' as const;
  }

  if (numeric > dangerThreshold) {
    return 'danger' as const;
  }

  if (numeric > warningThreshold) {
    return 'warning' as const;
  }

  return 'normal' as const;
}

function formatDateTime(value?: string | null): string {
  return value || '--';
}

function serializeQuery(query?: DataCenterJumpQuery | null): Record<string, string> {
  if (!query) {
    return {};
  }

  return Object.fromEntries(
    Object.entries(query)
      .filter(([, value]) => value !== null && value !== undefined && value !== '')
      .map(([key, value]) => [key, String(value)]),
  );
}

function buildOverviewParams(): DataCenterOverviewQuery {
  return {
    stat_date: normalizeText(overviewFilters.stat_date) ?? null,
    days: overviewFilters.days,
    franchisee_id: normalizeNumber(overviewFilters.franchisee_id),
    store_id: normalizeNumber(overviewFilters.store_id),
  };
}

async function loadOverview() {
  overviewLoading.value = true;
  overviewError.value = '';

  try {
    overview.value = await adminDataCenterApi.getOverview(buildOverviewParams());
  } catch (error) {
    overview.value = null;
    overviewError.value = error instanceof Error ? error.message : '数据中心总览加载失败';
  } finally {
    overviewLoading.value = false;
  }
}

async function loadOptions() {
  if (optionLoading.value || optionsLoaded.value) {
    return;
  }

  optionLoading.value = true;

  try {
    const [franchiseeResponse, storeResponse] = await Promise.all([
      adminFranchiseeApi.list({ page: 1, page_size: 100 }),
      adminStoreApi.list({ page: 1, page_size: 100 }),
    ]);

    franchisees.value = franchiseeResponse.items;
    stores.value = storeResponse.items;
    optionsLoaded.value = true;
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : '筛选项加载失败');
  } finally {
    optionLoading.value = false;
  }
}

async function ensureOptionsLoaded() {
  if (!optionsLoaded.value) {
    await loadOptions();
  }
}

function buildAlertParams(): DataCenterAlertFilterModel {
  return {
    status: alertFilters.status || undefined,
    rule_code: normalizeText(alertFilters.rule_code),
    severity: alertFilters.severity || undefined,
    store_id: normalizeNumber(alertFilters.store_id),
    subject_type: alertFilters.subject_type || undefined,
    date_from: normalizeText(alertFilters.date_from),
    date_to: normalizeText(alertFilters.date_to),
    page: alertFilters.page,
    page_size: alertFilters.page_size,
  };
}

async function loadAlerts() {
  alertsLoading.value = true;
  alertsError.value = '';

  try {
    alerts.value = await adminDataCenterApi.listAlerts(buildAlertParams());
  } catch (error) {
    alertsError.value = error instanceof Error ? error.message : '告警列表加载失败';
    alerts.value = {
      items: [],
      meta: { page: 1, page_size: alertFilters.page_size, total: 0, total_pages: 0 },
      status_summary: { total: 0, pending: 0, ignored: 0, recovered: 0 },
    };
  } finally {
    alertsLoading.value = false;
  }
}

function buildHealthParams(): StoreHealthListFilterModel {
  return {
    stat_date: normalizeText(healthFilters.stat_date),
    franchisee_id: normalizeNumber(healthFilters.franchisee_id),
    store_id: normalizeNumber(healthFilters.store_id),
    score_min: normalizeNumber(healthFilters.score_min),
    score_max: normalizeNumber(healthFilters.score_max),
    page: healthFilters.page,
    page_size: healthFilters.page_size,
  };
}

async function loadHealth() {
  healthLoading.value = true;
  healthError.value = '';

  try {
    health.value = await adminDataCenterApi.listStoreHealth(buildHealthParams());
  } catch (error) {
    healthError.value = error instanceof Error ? error.message : '门店健康数据加载失败';
    health.value = {
      items: [],
      meta: { page: 1, page_size: healthFilters.page_size, total: 0, total_pages: 0 },
      score_summary: {},
    };
  } finally {
    healthLoading.value = false;
  }
}

function openStoreDetail(storeId?: number | null) {
  if (!storeId) {
    return;
  }

  void router.push({
    name: 'stores',
    query: {
      mode: 'detail',
      store_id: String(storeId),
    },
  });
}

function openFranchiseeDetail(franchiseeId?: number | null) {
  if (!franchiseeId) {
    return;
  }

  void router.push({
    name: 'franchisee-detail',
    params: { franchiseeId: String(franchiseeId) },
  });
}

function openOrders(query?: DataCenterJumpQuery | null) {
  void router.push({
    name: 'orders',
    query: serializeQuery(query),
  });
}

function openJumpLink(link?: DataCenterJumpLink | null): boolean {
  if (!link) {
    return false;
  }

  if (link.name === 'orders' || link.name === 'reservations') {
    openOrders(link.query || undefined);
    return true;
  }

  if (link.name === 'stores') {
    const storeId = normalizeNumber((link.query?.store_id as string | number | undefined) ?? null);
    openStoreDetail(storeId ?? null);
    return true;
  }

  if (link.name === 'franchisee-detail') {
    const franchiseeId = normalizeNumber((link.params?.franchiseeId as string | number | undefined) ?? null);
    openFranchiseeDetail(franchiseeId ?? null);
    return true;
  }

  return false;
}

function openStoreRanking(item: { store_id?: number | null; jump_links?: DataCenterStoreRankingItem['jump_links'] }) {
  if (openJumpLink(item.jump_links?.store_detail)) {
    return;
  }
  openStoreDetail(item.store_id ?? null);
}

function openFranchiseeRanking(item: { franchisee_id?: number | null; jump_links?: DataCenterFranchiseeRankingItem['jump_links'] }) {
  if (openJumpLink(item.jump_links?.franchisee_detail)) {
    return;
  }
  openFranchiseeDetail(item.franchisee_id ?? null);
}

function openHealthStore(item: StoreHealthListItem) {
  if (openJumpLink(item.jump_links?.store_detail)) {
    return;
  }
  openStoreDetail(item.store_id);
}

function openHealthFranchisee(item: StoreHealthListItem) {
  if (openJumpLink(item.jump_links?.franchisee_detail)) {
    return;
  }
  openFranchiseeDetail(item.franchisee_id);
}

function openAlertTarget(item: DataCenterAlertListItem | DataCenterAlertDetailResponse) {
  const payload = item.payload_json ?? {};
  const jumpLinks = (payload.jump_links as Record<string, unknown> | undefined) ?? {};

  if (openJumpLink((jumpLinks.orders as DataCenterJumpLink | undefined) ?? null)) {
    return;
  }

  if (openJumpLink((jumpLinks.store_detail as DataCenterJumpLink | undefined) ?? null)) {
    return;
  }

  if ('subject' in item) {
    openStoreDetail(item.subject.store_id ?? null);
    return;
  }

  openStoreDetail(item.store_id ?? null);
}

async function openAlertDetail(item: DataCenterAlertListItem) {
  alertDetailVisible.value = true;
  alertDetailLoading.value = true;
  alertDetail.value = null;

  try {
    alertDetail.value = await adminDataCenterApi.getAlertDetail(item.id);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '告警详情加载失败');
  } finally {
    alertDetailLoading.value = false;
  }
}

function handleOverviewSearch() {
  void loadOverview();
}

function handleOverviewReset() {
  overviewFilters.stat_date = '';
  overviewFilters.days = 7;
  overviewFilters.franchisee_id = null;
  overviewFilters.store_id = null;
  void loadOverview();
}

function handleAlertSearch() {
  alertFilters.page = 1;
  void loadAlerts();
}

function handleAlertReset() {
  alertFilters.status = '';
  alertFilters.rule_code = '';
  alertFilters.severity = '';
  alertFilters.store_id = '';
  alertFilters.subject_type = '';
  alertFilters.date_from = '';
  alertFilters.date_to = '';
  alertFilters.page = 1;
  alertFilters.page_size = 20;
  void loadAlerts();
}

function handleHealthSearch() {
  healthFilters.page = 1;
  void loadHealth();
}

function handleHealthReset() {
  healthFilters.stat_date = '';
  healthFilters.franchisee_id = '';
  healthFilters.store_id = '';
  healthFilters.score_min = '';
  healthFilters.score_max = '';
  healthFilters.page = 1;
  healthFilters.page_size = 20;
  void loadHealth();
}

function handleAlertPageChange(page: number) {
  alertFilters.page = page;
  void loadAlerts();
}

function handleHealthPageChange(page: number) {
  healthFilters.page = page;
  void loadHealth();
}

function handleRefresh() {
  if (activeTab.value === 'overview') {
    void loadOverview();
    return;
  }

  if (activeTab.value === 'alerts') {
    void ensureOptionsLoaded().then(() => loadAlerts());
    return;
  }

  void ensureOptionsLoaded().then(() => loadHealth());
}

watch(
  () => overviewFilters.franchisee_id,
  () => {
    overviewFilters.store_id = null;
  },
);

watch(
  activeTab,
  async (tab) => {
    if (tab === 'overview' && !overview.value && !overviewLoading.value) {
      void loadOverview();
      return;
    }

    await ensureOptionsLoaded();

    if (tab === 'alerts' && alerts.value.items.length === 0 && !alertsLoading.value) {
      void loadAlerts();
      return;
    }

    if (tab === 'health' && health.value.items.length === 0 && !healthLoading.value) {
      void loadHealth();
    }
  },
  { immediate: true },
);

onMounted(() => {
  void Promise.all([loadOverview(), ensureOptionsLoaded()]);
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>数据分析中心</h2>
          <p>统一查看经营指标、业务告警和门店健康评分，支撑运营与管理层日常判断。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="handleRefresh">
            刷新当前页
          </el-button>
        </div>
      </div>

      <div class="content-panel tab-shell">
        <el-segmented
          :model-value="activeTab"
          :options="[
            { label: '经营总览', value: 'overview' },
            { label: '业务告警', value: 'alerts' },
            { label: '门店健康', value: 'health' },
          ]"
          @change="handleTabChange"
        />
      </div>

      <template v-if="activeTab === 'overview'">
        <el-alert
          v-if="overviewError"
          type="warning"
          show-icon
          :closable="false"
          :title="overviewError"
          class="page-alert"
        />

        <div class="content-panel">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="统计日期">
              <el-date-picker
                v-model="overviewFilters.stat_date"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="默认今天"
                style="width: 160px"
              />
            </el-form-item>

            <el-form-item label="趋势天数">
              <el-input-number v-model="overviewFilters.days" :min="1" :max="30" />
            </el-form-item>

            <el-form-item label="加盟商">
              <el-select
                v-model="overviewFilters.franchisee_id"
                clearable
                filterable
                placeholder="全部加盟商"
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

            <el-form-item label="门店">
              <el-select
                v-model="overviewFilters.store_id"
                clearable
                filterable
                placeholder="全部门店"
                style="width: 220px"
              >
                <el-option
                  v-for="store in stores.filter((item) => !overviewFilters.franchisee_id || item.franchisee_id === overviewFilters.franchisee_id)"
                  :key="store.id"
                  :label="store.name"
                  :value="store.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item>
              <el-button type="primary" :icon="Search" @click="handleOverviewSearch">
                查询
              </el-button>
              <el-button @click="handleOverviewReset">
                重置
              </el-button>
            </el-form-item>
          </el-form>
        </div>

        <DataCenterMetricCardGrid :items="overviewMetrics" />

        <div class="overview-grid">
          <div class="content-panel">
            <DashboardTrendChart
              title="营收趋势"
              subtitle="按支付成功时间展示营收、退款和净营收变化。"
              :series="overview?.revenue_trend.series ?? []"
              :lines="revenueLines"
              value-mode="currency"
            />
            <el-empty v-if="!overviewLoading && !(overview?.revenue_trend.series?.length)" description="暂无营收趋势数据" />
          </div>

          <div class="content-panel">
            <DashboardTrendChart
              title="订单趋势"
              subtitle="展示下单、支付成功和异常订单的变化。"
              :series="overview?.order_trend.series ?? []"
              :lines="orderLines"
              value-mode="count"
            />
            <el-empty v-if="!overviewLoading && !(overview?.order_trend.series?.length)" description="暂无订单趋势数据" />
          </div>
        </div>

        <div class="overview-grid">
          <RankingTableCard
            title="门店营收排行"
            subtitle="按门店营收排序，可直接进入门店详情。"
            entity-label="门店"
            :items="overview?.store_revenue_ranking.items ?? []"
            :loading="overviewLoading"
            @open="openStoreRanking"
          />

          <RankingTableCard
            title="加盟商营收排行"
            subtitle="按加盟商营收排序，可直接查看主体详情。"
            entity-label="加盟商"
            :items="overview?.franchisee_revenue_ranking.items ?? []"
            :loading="overviewLoading"
            @open="openFranchiseeRanking"
          />
        </div>

        <div class="overview-grid">
          <div class="content-panel">
            <DashboardDonutChart
              title="支付渠道占比"
              subtitle="按交易笔数展示各支付渠道的结构占比。"
              :segments="paymentMixSegments"
              center-label="交易"
            />
            <el-empty v-if="!overviewLoading && paymentMixSegments.length === 0" description="暂无支付渠道数据" />
          </div>

          <HotPeriodBarList :items="overview?.hot_periods.items ?? []" :loading="overviewLoading" />
        </div>

        <div class="content-panel glossary-panel">
          <div class="glossary-panel__head">
            <div>
              <h3>指标口径说明</h3>
              <p>这里统一记录当前数据中心的统计口径，避免前后端或运营口头理解不一致。</p>
            </div>
          </div>

          <div v-if="glossaryItems.length > 0" class="glossary-grid">
            <article v-for="item in glossaryItems" :key="item.key" class="glossary-item">
              <strong>{{ item.label }}</strong>
              <span>{{ item.description }}</span>
            </article>
          </div>
          <el-empty v-else description="暂无指标口径说明" />
        </div>
      </template>

      <template v-else-if="activeTab === 'alerts'">
        <el-alert
          v-if="alertsError"
          type="warning"
          show-icon
          :closable="false"
          :title="alertsError"
          class="page-alert"
        />

        <DataCenterMetricCardGrid :items="alertSummaryCards" />

        <div class="content-panel">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="状态">
              <el-select v-model="alertFilters.status" clearable placeholder="全部" style="width: 150px">
                <el-option label="待处理" value="pending" />
                <el-option label="已忽略" value="ignored" />
                <el-option label="已恢复" value="recovered" />
              </el-select>
            </el-form-item>

            <el-form-item label="级别">
              <el-select v-model="alertFilters.severity" clearable placeholder="全部" style="width: 150px">
                <el-option label="预警" value="warning" />
                <el-option label="严重" value="critical" />
              </el-select>
            </el-form-item>

            <el-form-item label="主体">
              <el-select v-model="alertFilters.subject_type" clearable placeholder="全部" style="width: 150px">
                <el-option label="门店" value="store" />
                <el-option label="房间" value="room" />
              </el-select>
            </el-form-item>

            <el-form-item label="门店">
              <el-select
                v-model="alertFilters.store_id"
                clearable
                filterable
                placeholder="全部门店"
                style="width: 220px"
                :loading="optionLoading"
              >
                <el-option
                  v-for="store in stores"
                  :key="store.id"
                  :label="store.name"
                  :value="store.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="开始日期">
              <el-date-picker
                v-model="alertFilters.date_from"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="开始日期"
                style="width: 150px"
              />
            </el-form-item>

            <el-form-item label="结束日期">
              <el-date-picker
                v-model="alertFilters.date_to"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="结束日期"
                style="width: 150px"
              />
            </el-form-item>

            <el-form-item>
              <el-button type="primary" :icon="Search" @click="handleAlertSearch">
                查询
              </el-button>
              <el-button @click="handleAlertReset">
                重置
              </el-button>
            </el-form-item>
          </el-form>

          <el-table :data="alerts.items" :loading="alertsLoading" empty-text="暂无告警">
            <el-table-column label="告警" min-width="260">
              <template #default="{ row }">
                <div class="table-primary">
                  <strong>{{ row.title }}</strong>
                  <span>{{ row.summary || '--' }}</span>
                </div>
              </template>
            </el-table-column>

            <el-table-column label="规则" min-width="150">
              <template #default="{ row }">
                {{ row.rule_name || row.rule_code }}
              </template>
            </el-table-column>

            <el-table-column label="主体" min-width="150">
              <template #default="{ row }">
                <div class="table-primary">
                  <strong>{{ row.store_name || row.room_name || '--' }}</strong>
                  <span>{{ row.subject_type }}</span>
                </div>
              </template>
            </el-table-column>

            <el-table-column label="级别" width="110">
              <template #default="{ row }">
                <AnalysisStatusTag mode="severity" :value="row.severity" />
              </template>
            </el-table-column>

            <el-table-column label="状态" width="110">
              <template #default="{ row }">
                <AnalysisStatusTag mode="status" :value="row.status" />
              </template>
            </el-table-column>

            <el-table-column label="最近发现时间" min-width="180">
              <template #default="{ row }">
                {{ formatDateTime(row.last_detected_at || row.first_detected_at) }}
              </template>
            </el-table-column>

            <el-table-column label="操作" width="180">
              <template #default="{ row }">
                <el-button text type="primary" :icon="View" @click="openAlertDetail(row)">
                  详情
                </el-button>
                <el-button text type="primary" :icon="ArrowRightBold" @click="openAlertTarget(row)">
                  下钻
                </el-button>
              </template>
            </el-table-column>
          </el-table>

          <div class="pagination-row">
            <el-pagination
              background
              layout="total, prev, pager, next"
              :current-page="alerts.meta.page || 1"
              :page-size="alerts.meta.page_size || 20"
              :total="alerts.meta.total || 0"
              @current-change="handleAlertPageChange"
            />
          </div>
        </div>
      </template>

      <template v-else>
        <el-alert
          v-if="healthError"
          type="warning"
          show-icon
          :closable="false"
          :title="healthError"
          class="page-alert"
        />

        <DataCenterMetricCardGrid :items="healthSummaryCards" />

        <div class="content-panel">
          <el-form :inline="true" class="filter-form">
            <el-form-item label="统计日期">
              <el-date-picker
                v-model="healthFilters.stat_date"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="请选择日期"
                style="width: 160px"
              />
            </el-form-item>

            <el-form-item label="加盟商">
              <el-select
                v-model="healthFilters.franchisee_id"
                clearable
                filterable
                placeholder="全部加盟商"
                style="width: 220px"
                :loading="optionLoading"
              >
                <el-option
                  v-for="franchisee in franchisees"
                  :key="franchisee.id"
                  :label="franchisee.name"
                  :value="franchisee.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="门店">
              <el-select
                v-model="healthFilters.store_id"
                clearable
                filterable
                placeholder="全部门店"
                style="width: 220px"
                :loading="optionLoading"
              >
                <el-option
                  v-for="store in stores"
                  :key="store.id"
                  :label="store.name"
                  :value="store.id"
                />
              </el-select>
            </el-form-item>

            <el-form-item label="最低分">
              <el-input v-model="healthFilters.score_min" placeholder="最低分" style="width: 90px" />
            </el-form-item>

            <el-form-item label="最高分">
              <el-input v-model="healthFilters.score_max" placeholder="最高分" style="width: 90px" />
            </el-form-item>

            <el-form-item>
              <el-button type="primary" :icon="Search" @click="handleHealthSearch">
                查询
              </el-button>
              <el-button @click="handleHealthReset">
                重置
              </el-button>
            </el-form-item>
          </el-form>

          <el-table :data="health.items" :loading="healthLoading" empty-text="暂无门店健康数据">
            <el-table-column label="门店" min-width="220">
              <template #default="{ row }">
                <div class="table-primary">
                  <strong>{{ row.store_name }}</strong>
                  <span>{{ row.franchisee_name || '--' }}</span>
                </div>
              </template>
            </el-table-column>

            <el-table-column label="总分" width="140">
              <template #default="{ row }">
                <HealthScoreBadge :score="row.total_score" :risk-level="row.risk_level" />
              </template>
            </el-table-column>

            <el-table-column label="营收" width="100">
              <template #default="{ row }">{{ toScore(row.revenue_score) }}</template>
            </el-table-column>

            <el-table-column label="退款" width="100">
              <template #default="{ row }">{{ toScore(row.refund_score) }}</template>
            </el-table-column>

            <el-table-column label="设备" width="100">
              <template #default="{ row }">{{ toScore(row.device_score) }}</template>
            </el-table-column>

            <el-table-column label="保洁" width="100">
              <template #default="{ row }">{{ toScore(row.cleaning_score) }}</template>
            </el-table-column>

            <el-table-column label="使用率" width="100">
              <template #default="{ row }">{{ toScore(row.utilization_score) }}</template>
            </el-table-column>

            <el-table-column label="风险" width="120">
              <template #default="{ row }">
                <AnalysisStatusTag mode="severity" :value="row.risk_level === 'risk' ? 'critical' : 'warning'" />
              </template>
            </el-table-column>

            <el-table-column label="操作" width="210">
              <template #default="{ row }">
                <el-button text type="primary" @click="openHealthStore(row)">
                  门店详情
                </el-button>
                <el-button text type="primary" @click="openHealthFranchisee(row)">
                  加盟商详情
                </el-button>
              </template>
            </el-table-column>
          </el-table>

          <div class="pagination-row">
            <el-pagination
              background
              layout="total, prev, pager, next"
              :current-page="health.meta.page || 1"
              :page-size="health.meta.page_size || 20"
              :total="health.meta.total || 0"
              @current-change="handleHealthPageChange"
            />
          </div>
        </div>
      </template>
    </section>

    <el-dialog v-model="alertDetailVisible" title="告警详情" width="760px" destroy-on-close>
      <el-skeleton :loading="alertDetailLoading" animated :rows="8">
        <template #default>
          <div v-if="alertDetail" class="alert-detail-body">
            <el-descriptions :column="2" border>
              <el-descriptions-item label="标题">{{ alertDetail.title }}</el-descriptions-item>
              <el-descriptions-item label="规则">{{ alertDetail.rule.name || alertDetail.rule.code }}</el-descriptions-item>
              <el-descriptions-item label="级别">
                <AnalysisStatusTag mode="severity" :value="alertDetail.severity" />
              </el-descriptions-item>
              <el-descriptions-item label="状态">
                <AnalysisStatusTag mode="status" :value="alertDetail.status" />
              </el-descriptions-item>
              <el-descriptions-item label="门店">{{ alertDetail.subject.store_name || '--' }}</el-descriptions-item>
              <el-descriptions-item label="房间">{{ alertDetail.subject.room_name || '--' }}</el-descriptions-item>
              <el-descriptions-item label="最近发现">
                {{ formatDateTime(alertDetail.last_detected_at || alertDetail.first_detected_at) }}
              </el-descriptions-item>
              <el-descriptions-item label="恢复时间">{{ formatDateTime(alertDetail.resolved_at) }}</el-descriptions-item>
            </el-descriptions>

            <div class="content-panel dialog-panel">
              <h3>摘要</h3>
              <p>{{ alertDetail.summary || '暂无摘要。' }}</p>
            </div>

            <div v-if="alertDetail.store_health_score" class="content-panel dialog-panel">
              <h3>关联门店健康分</h3>
              <div class="dialog-health-row">
                <HealthScoreBadge
                  :score="Number(alertDetail.store_health_score.total_score || 0)"
                  :risk-level="null"
                />
                <span>统计日期：{{ alertDetail.store_health_score.stat_date || '--' }}</span>
              </div>
            </div>

            <div class="content-panel dialog-panel">
              <h3>原始载荷</h3>
              <pre>{{ JSON.stringify(alertDetail.payload_json || {}, null, 2) }}</pre>
            </div>
          </div>
        </template>
      </el-skeleton>

      <template #footer>
        <el-button @click="alertDetailVisible = false">关闭</el-button>
        <el-button type="primary" :icon="ArrowRightBold" @click="alertDetail && openAlertTarget(alertDetail)">
          继续下钻
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.page-alert {
  margin-bottom: 16px;
}

.tab-shell {
  margin-bottom: 16px;
}

.overview-grid {
  display: grid;
  gap: 16px;
  margin-top: 16px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.filter-form {
  margin-bottom: 0;
}

.pagination-row {
  display: flex;
  justify-content: flex-end;
  margin-top: 18px;
}

.table-primary {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.table-primary strong {
  color: #0f172a;
  font-size: 13px;
}

.table-primary span {
  color: #64748b;
  font-size: 12px;
}

.alert-detail-body {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.dialog-panel {
  gap: 10px;
}

.dialog-panel h3,
.glossary-panel__head h3 {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
}

.dialog-panel p,
.glossary-panel__head p {
  margin: 0;
  color: #475569;
  line-height: 1.7;
}

.dialog-panel pre {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
  color: #0f172a;
  font-size: 12px;
  line-height: 1.7;
}

.dialog-health-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.glossary-panel {
  margin-top: 16px;
  gap: 16px;
}

.glossary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.glossary-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 14px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
}

.glossary-item strong {
  color: #0f172a;
  font-size: 14px;
}

.glossary-item span {
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

@media (max-width: 1100px) {
  .overview-grid,
  .glossary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
