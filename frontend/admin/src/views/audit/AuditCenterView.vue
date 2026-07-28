<script setup lang="ts">
import { RefreshRight, Search, View } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminAuditApi from '@/api/audit';
import adminFranchiseeApi from '@/api/franchisees';
import adminStoreApi from '@/api/stores';
import type {
  AuditExceptionItem,
  AuditFilters,
  AuditLogItem,
  AuditOverviewResponse,
} from '@/api/types/audit';
import type { FranchiseeSummary } from '@/api/types/franchisee';
import type { StoreSummary } from '@/api/types/store';

const loading = ref(false);
const overviewLoading = ref(false);
const exceptionLoading = ref(false);
const detailVisible = ref(false);
const currentDetail = ref<AuditLogItem | AuditExceptionItem | null>(null);

const overview = ref<AuditOverviewResponse | null>(null);
const logs = ref<AuditLogItem[]>([]);
const exceptions = ref<AuditExceptionItem[]>([]);
const total = ref(0);

const stores = ref<StoreSummary[]>([]);
const franchisees = ref<FranchiseeSummary[]>([]);
const optionLoading = ref(false);

const filters = reactive<Required<Pick<AuditFilters, 'page' | 'page_size'>> & Omit<AuditFilters, 'page' | 'page_size'>>({
  category: '',
  module: '',
  level: '',
  status: '',
  franchisee_id: '',
  store_id: '',
  keyword: '',
  order_no: '',
  operator_keyword: '',
  date_from: '',
  date_to: '',
  page: 1,
  page_size: 20,
});

const categoryOptions = [
  { label: '登录日志', value: 'admin_login' },
  { label: '权限变更', value: 'permission_change' },
  { label: '财务审核', value: 'finance_audit' },
  { label: '房态修改', value: 'room_state_change' },
  { label: '设备控制', value: 'device_control' },
  { label: '规则变更', value: 'coupon_rule_change' },
  { label: '第三方验券', value: 'third_party_writeoff' },
  { label: '内容发布', value: 'content_operation' },
  { label: '订单操作', value: 'order_operation' },
];

const moduleOptions = [
  { label: '系统', value: 'system' },
  { label: '商户', value: 'merchant' },
  { label: '权限', value: 'permission' },
  { label: '财务', value: 'finance' },
  { label: '房间', value: 'room' },
  { label: '设备', value: 'device' },
  { label: '营销', value: 'marketing' },
  { label: '第三方', value: 'third_party' },
  { label: '内容', value: 'content' },
  { label: '订单', value: 'order' },
];

const levelOptions = [
  { label: '信息', value: 'info' },
  { label: '警告', value: 'warning' },
  { label: '严重', value: 'critical' },
];

const statusOptions = [
  { label: '成功', value: 'success' },
  { label: '失败', value: 'failed' },
  { label: '待处理', value: 'pending' },
  { label: '处理中', value: 'processing' },
  { label: '已恢复', value: 'recovered' },
  { label: '已忽略', value: 'ignored' },
];

const summaryCards = computed(() => {
  const cards = overview.value?.summary_cards;
  return [
    { key: 'log_total', label: '日志总量', value: cards?.log_total ?? 0, tone: 'normal' },
    { key: 'exception_total', label: '异常事件', value: cards?.exception_total ?? 0, tone: 'warning' },
    { key: 'critical_total', label: '严重事件', value: cards?.critical_total ?? 0, tone: 'danger' },
    { key: 'warning_total', label: '警告事件', value: cards?.warning_total ?? 0, tone: 'warning' },
  ];
});

function tagTypeByLevel(level?: string) {
  if (level === 'critical') {
    return 'danger';
  }

  if (level === 'warning') {
    return 'warning';
  }

  return 'info';
}

function tagTypeByStatus(status?: string) {
  if (status === 'success' || status === 'recovered') {
    return 'success';
  }

  if (status === 'failed') {
    return 'danger';
  }

  if (status === 'pending' || status === 'processing') {
    return 'warning';
  }

  return 'info';
}

function buildParams(): AuditFilters {
  return {
    category: filters.category || undefined,
    module: filters.module || undefined,
    level: filters.level || undefined,
    status: filters.status || undefined,
    franchisee_id: filters.franchisee_id || undefined,
    store_id: filters.store_id || undefined,
    keyword: filters.keyword || undefined,
    order_no: filters.order_no || undefined,
    operator_keyword: filters.operator_keyword || undefined,
    date_from: filters.date_from || undefined,
    date_to: filters.date_to || undefined,
    page: filters.page,
    page_size: filters.page_size,
  };
}

async function loadOptions() {
  if (optionLoading.value) {
    return;
  }

  optionLoading.value = true;
  try {
    const [storeResponse, franchiseeResponse] = await Promise.all([
      adminStoreApi.list({ page: 1, page_size: 100 }),
      adminFranchiseeApi.list({ page: 1, page_size: 100 }),
    ]);
    stores.value = storeResponse.items;
    franchisees.value = franchiseeResponse.items;
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : '筛选项加载失败');
  } finally {
    optionLoading.value = false;
  }
}

async function loadOverview() {
  overviewLoading.value = true;
  try {
    overview.value = await adminAuditApi.getOverview(buildParams());
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : '审计概览加载失败');
    overview.value = null;
  } finally {
    overviewLoading.value = false;
  }
}

async function loadLogs() {
  loading.value = true;
  try {
    const response = await adminAuditApi.listLogs(buildParams());
    logs.value = response.items;
    total.value = response.meta.total;
  } catch (error) {
    logs.value = [];
    total.value = 0;
    ElMessage.error(error instanceof Error ? error.message : '审计日志加载失败');
  } finally {
    loading.value = false;
  }
}

async function loadExceptions() {
  exceptionLoading.value = true;
  try {
    const response = await adminAuditApi.listExceptions(buildParams());
    exceptions.value = response.items;
  } catch (error) {
    exceptions.value = [];
    ElMessage.warning(error instanceof Error ? error.message : '异常事件加载失败');
  } finally {
    exceptionLoading.value = false;
  }
}

async function loadAll() {
  await Promise.all([loadOptions(), loadOverview(), loadLogs(), loadExceptions()]);
}

function handleSearch() {
  filters.page = 1;
  void Promise.all([loadOverview(), loadLogs(), loadExceptions()]);
}

function handleReset() {
  filters.category = '';
  filters.module = '';
  filters.level = '';
  filters.status = '';
  filters.franchisee_id = '';
  filters.store_id = '';
  filters.keyword = '';
  filters.order_no = '';
  filters.operator_keyword = '';
  filters.date_from = '';
  filters.date_to = '';
  filters.page = 1;
  filters.page_size = 20;
  void Promise.all([loadOverview(), loadLogs(), loadExceptions()]);
}

function handleRefresh() {
  void Promise.all([loadOverview(), loadLogs(), loadExceptions()]);
}

function openDetail(item: AuditLogItem | AuditExceptionItem) {
  currentDetail.value = item;
  detailVisible.value = true;
}

function handlePageChange(page: number) {
  filters.page = page;
  void loadLogs();
}

onMounted(() => {
  void loadAll();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>风控与审计中心</h2>
          <p>统一查看登录、权限、财务、房态、设备、卡券和第三方验券链路，支持按人、门店、加盟商和时间范围检索。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" :loading="loading || overviewLoading || exceptionLoading" @click="handleRefresh">
            刷新
          </el-button>
        </div>
      </div>

      <div class="content-panel">
        <el-form :inline="true" class="filter-form">
          <el-form-item label="分类">
            <el-select v-model="filters.category" clearable placeholder="全部分类" style="width: 160px">
              <el-option v-for="item in categoryOptions" :key="item.value" :label="item.label" :value="item.value" />
            </el-select>
          </el-form-item>

          <el-form-item label="模块">
            <el-select v-model="filters.module" clearable placeholder="全部模块" style="width: 160px">
              <el-option v-for="item in moduleOptions" :key="item.value" :label="item.label" :value="item.value" />
            </el-select>
          </el-form-item>

          <el-form-item label="等级">
            <el-select v-model="filters.level" clearable placeholder="全部等级" style="width: 140px">
              <el-option v-for="item in levelOptions" :key="item.value" :label="item.label" :value="item.value" />
            </el-select>
          </el-form-item>

          <el-form-item label="状态">
            <el-select v-model="filters.status" clearable placeholder="全部状态" style="width: 140px">
              <el-option v-for="item in statusOptions" :key="item.value" :label="item.label" :value="item.value" />
            </el-select>
          </el-form-item>

          <el-form-item label="加盟商">
            <el-select
              v-model="filters.franchisee_id"
              clearable
              filterable
              placeholder="全部加盟商"
              style="width: 220px"
              :loading="optionLoading"
            >
              <el-option v-for="item in franchisees" :key="item.id" :label="item.name" :value="item.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="门店">
            <el-select
              v-model="filters.store_id"
              clearable
              filterable
              placeholder="全部门店"
              style="width: 220px"
              :loading="optionLoading"
            >
              <el-option v-for="item in stores" :key="item.id" :label="item.name" :value="item.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="关键词">
            <el-input v-model="filters.keyword" clearable placeholder="标题 / 摘要 / 门店 / 加盟商" style="width: 240px" />
          </el-form-item>

          <el-form-item label="订单号">
            <el-input v-model="filters.order_no" clearable placeholder="订单号 / 请求号" style="width: 180px" />
          </el-form-item>

          <el-form-item label="操作人">
            <el-input v-model="filters.operator_keyword" clearable placeholder="姓名 / ID / 类型" style="width: 180px" />
          </el-form-item>

          <el-form-item label="开始日期">
            <el-date-picker v-model="filters.date_from" type="date" value-format="YYYY-MM-DD" placeholder="开始日期" style="width: 150px" />
          </el-form-item>

          <el-form-item label="结束日期">
            <el-date-picker v-model="filters.date_to" type="date" value-format="YYYY-MM-DD" placeholder="结束日期" style="width: 150px" />
          </el-form-item>

          <el-form-item>
            <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="metric-grid">
        <article v-for="card in summaryCards" :key="card.key" class="metric-card">
          <span class="metric-card__label">{{ card.label }}</span>
          <strong class="metric-card__value">{{ card.value }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <div class="panel-head">
          <div>
            <h3>统一日志列表</h3>
            <p>高风险操作需要能追踪到人、时间、对象与前后变更摘要。</p>
          </div>
        </div>

        <el-table :data="logs" border stripe v-loading="loading" empty-text="暂无审计日志">
          <el-table-column label="时间" min-width="170">
            <template #default="{ row }">{{ row.occurred_at || '--' }}</template>
          </el-table-column>
          <el-table-column label="分类" min-width="120">
            <template #default="{ row }">{{ row.category_label }}</template>
          </el-table-column>
          <el-table-column label="模块" min-width="100">
            <template #default="{ row }">{{ row.module_label }}</template>
          </el-table-column>
          <el-table-column label="等级" width="110">
            <template #default="{ row }">
              <el-tag :type="tagTypeByLevel(row.level)">{{ row.level }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="110">
            <template #default="{ row }">
              <el-tag :type="tagTypeByStatus(row.status)">{{ row.status }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="事件" min-width="280">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.title }}</strong>
                <span>{{ row.summary || '--' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="操作人" min-width="160">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.operator_name || '--' }}</strong>
                <span>{{ row.operator_type || '--' }}{{ row.operator_id ? ` #${row.operator_id}` : '' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="门店 / 加盟商" min-width="200">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.store_name || '--' }}</strong>
                <span>{{ row.franchisee_name || '--' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="对象" min-width="160">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.object_type || '--' }}</strong>
                <span>{{ row.object_id || row.order_no || '--' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="100">
            <template #default="{ row }">
              <el-button text type="primary" :icon="View" @click="openDetail(row)">详情</el-button>
            </template>
          </el-table-column>
        </el-table>

        <div class="pagination-row">
          <el-pagination
            background
            layout="total, prev, pager, next"
            :current-page="filters.page"
            :page-size="filters.page_size"
            :total="total"
            @current-change="handlePageChange"
          />
        </div>
      </div>

      <div class="content-panel">
        <div class="panel-head">
          <div>
            <h3>异常事件中心</h3>
            <p>统一收口跨模块异常，优先处理严重级别和待恢复状态。</p>
          </div>
        </div>

        <el-table :data="exceptions" border stripe v-loading="exceptionLoading" empty-text="暂无异常事件">
          <el-table-column label="时间" min-width="170">
            <template #default="{ row }">{{ row.occurred_at || '--' }}</template>
          </el-table-column>
          <el-table-column label="模块" min-width="120">
            <template #default="{ row }">{{ row.module_label }}</template>
          </el-table-column>
          <el-table-column label="等级" width="110">
            <template #default="{ row }">
              <el-tag :type="tagTypeByLevel(row.level)">{{ row.level }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="110">
            <template #default="{ row }">
              <el-tag :type="tagTypeByStatus(row.status)">{{ row.status }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="事件" min-width="320">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.title }}</strong>
                <span>{{ row.summary || '--' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="门店 / 加盟商" min-width="220">
            <template #default="{ row }">
              <div class="table-primary">
                <strong>{{ row.store_name || '--' }}</strong>
                <span>{{ row.franchisee_name || '--' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="100">
            <template #default="{ row }">
              <el-button text type="primary" :icon="View" @click="openDetail(row)">详情</el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </section>

    <el-dialog v-model="detailVisible" title="审计详情" width="760px" destroy-on-close>
      <div v-if="currentDetail" class="detail-body">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="标题">{{ currentDetail.title }}</el-descriptions-item>
          <el-descriptions-item label="模块">
            {{ currentDetail.module_label }}
          </el-descriptions-item>
          <el-descriptions-item label="等级">
            <el-tag :type="tagTypeByLevel(currentDetail.level)">{{ currentDetail.level }}</el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag :type="tagTypeByStatus(currentDetail.status)">{{ currentDetail.status }}</el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="门店">{{ currentDetail.store_name || '--' }}</el-descriptions-item>
          <el-descriptions-item label="加盟商">{{ currentDetail.franchisee_name || '--' }}</el-descriptions-item>
          <el-descriptions-item label="订单号">{{ currentDetail.order_no || '--' }}</el-descriptions-item>
          <el-descriptions-item label="发生时间">{{ currentDetail.occurred_at || '--' }}</el-descriptions-item>
        </el-descriptions>

        <div v-if="'operator_name' in currentDetail" class="detail-panel">
          <h3>操作信息</h3>
          <p>{{ currentDetail.operator_name || '--' }} {{ currentDetail.operator_type || '--' }}{{ currentDetail.operator_id ? ` #${currentDetail.operator_id}` : '' }}</p>
        </div>

        <div class="detail-panel">
          <h3>摘要</h3>
          <p>{{ currentDetail.summary || '暂无摘要' }}</p>
        </div>

        <div v-if="'before_snapshot' in currentDetail && currentDetail.before_snapshot" class="detail-panel">
          <h3>变更前</h3>
          <pre>{{ JSON.stringify(currentDetail.before_snapshot, null, 2) }}</pre>
        </div>

        <div v-if="'after_snapshot' in currentDetail && currentDetail.after_snapshot" class="detail-panel">
          <h3>变更后</h3>
          <pre>{{ JSON.stringify(currentDetail.after_snapshot, null, 2) }}</pre>
        </div>

        <div v-if="currentDetail.payload" class="detail-panel">
          <h3>原始载荷</h3>
          <pre>{{ JSON.stringify(currentDetail.payload, null, 2) }}</pre>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<style scoped>
.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.metric-card {
  padding: 18px 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
}

.metric-card__label {
  display: block;
  color: #64748b;
  font-size: 13px;
}

.metric-card__value {
  display: block;
  margin-top: 10px;
  color: #0f172a;
  font-size: 28px;
  font-weight: 700;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.panel-head h3 {
  margin: 0;
  font-size: 18px;
}

.panel-head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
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

.pagination-row {
  display: flex;
  justify-content: flex-end;
  margin-top: 18px;
}

.detail-body {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.detail-panel h3 {
  margin: 0 0 8px;
  font-size: 15px;
}

.detail-panel p,
.detail-panel pre {
  margin: 0;
  color: #334155;
  line-height: 1.7;
  white-space: pre-wrap;
  word-break: break-word;
}

@media (max-width: 1200px) {
  .metric-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 760px) {
  .metric-grid {
    grid-template-columns: 1fr;
  }
}
</style>
