<script setup lang="ts">
import { Download, RefreshRight, Search, View } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import adminFranchiseeApi from '@/api/franchisees';
import adminOrderApi from '@/api/orders';
import adminStoreApi from '@/api/stores';
import type { FranchiseeSummary } from '@/api/types/franchisee';
import type { AdminOrderFilterModel, AdminOrderSummary } from '@/api/types/order';
import type { StoreSummary } from '@/api/types/store';

type QuickFilterKey = 'today' | 'seven_days' | 'thirty_days' | 'unpaid' | 'paid';

const router = useRouter();
const loading = ref(false);
const exporting = ref(false);
const franchiseeLoading = ref(false);
const storeLoading = ref(false);
const items = ref<AdminOrderSummary[]>([]);
const total = ref(0);
const franchisees = ref<FranchiseeSummary[]>([]);
const stores = ref<StoreSummary[]>([]);

const filters = reactive<Required<Pick<AdminOrderFilterModel, 'page' | 'page_size'>> & Omit<AdminOrderFilterModel, 'page' | 'page_size'>>({
  page: 1,
  page_size: 20,
  order_no: '',
  franchisee_id: '',
  store_id: '',
  order_status: '',
  payment_status: '',
  time_field: 'created_at',
  date_from: '',
  date_to: '',
  sort_by: 'created_at',
  sort_order: 'desc',
  keyword: '',
  order_type: '',
  room_id: '',
  payment_method: '',
  exception_status: '',
});

const summaryCards = computed(() => ([
  {
    label: '当前页订单数',
    value: items.value.length,
    hint: '当前筛选条件下的结果数。',
  },
  {
    label: '已支付订单',
    value: items.value.filter((item) => item.payment_status === 'paid').length,
    hint: '最新支付状态为已支付。',
  },
  {
    label: '未支付订单',
    value: items.value.filter((item) => item.payment_status === 'unpaid').length,
    hint: '暂未有成功支付记录。',
  },
  {
    label: '本页实付金额',
    value: items.value
      .reduce((sum, item) => sum + Number(item.paid_amount ?? 0), 0)
      .toFixed(2),
    hint: '当前页实付金额汇总。',
  },
]));

function normalizeOptionalText(value: string | null | undefined): string | undefined {
  if (value === null || value === undefined) {
    return undefined;
  }

  const trimmed = value.trim();
  return trimmed === '' ? undefined : trimmed;
}

function buildListParams(): AdminOrderFilterModel {
  return {
    page: filters.page,
    page_size: filters.page_size,
    order_no: normalizeOptionalText(filters.order_no),
    franchisee_id: normalizeOptionalText(String(filters.franchisee_id ?? '')),
    store_id: normalizeOptionalText(String(filters.store_id ?? '')),
    keyword: normalizeOptionalText(filters.keyword),
    order_type: normalizeOptionalText(filters.order_type ?? ''),
    order_status: normalizeOptionalText(filters.order_status ?? ''),
    payment_status: normalizeOptionalText(filters.payment_status ?? ''),
    room_id: normalizeOptionalText(String(filters.room_id ?? '')),
    payment_method: normalizeOptionalText(filters.payment_method ?? ''),
    exception_status: normalizeOptionalText(filters.exception_status ?? ''),
    time_field: filters.time_field || 'created_at',
    date_from: normalizeOptionalText(filters.date_from ?? ''),
    date_to: normalizeOptionalText(filters.date_to ?? ''),
    sort_by: filters.sort_by || 'created_at',
    sort_order: filters.sort_order || 'desc',
  };
}

async function loadList() {
  loading.value = true;

  try {
    const response = await adminOrderApi.list(buildListParams());
    items.value = response.items;
    total.value = response.meta.total ?? response.items.length;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '订单列表加载失败。');
  } finally {
    loading.value = false;
  }
}

async function loadFilterOptions() {
  franchiseeLoading.value = true;
  storeLoading.value = true;

  try {
    const [franchiseeResponse, storeResponse] = await Promise.all([
      adminFranchiseeApi.list({ page: 1, page_size: 100 }),
      adminStoreApi.list({ page: 1, page_size: 100 }),
    ]);

    franchisees.value = franchiseeResponse.items;
    stores.value = storeResponse.items;
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : '筛选项加载失败。');
  } finally {
    franchiseeLoading.value = false;
    storeLoading.value = false;
  }
}

function handleSearch() {
  filters.page = 1;
  void loadList();
}

function handleReset() {
  filters.page = 1;
  filters.page_size = 20;
  filters.order_no = '';
  filters.franchisee_id = '';
  filters.store_id = '';
  filters.keyword = '';
  filters.order_type = '';
  filters.order_status = '';
  filters.payment_status = '';
  filters.room_id = '';
  filters.payment_method = '';
  filters.exception_status = '';
  filters.time_field = 'created_at';
  filters.date_from = '';
  filters.date_to = '';
  filters.sort_by = 'created_at';
  filters.sort_order = 'desc';
  void loadList();
}

function applyQuickFilter(type: QuickFilterKey) {
  const today = new Date();
  const formatDate = (value: Date) => value.toISOString().slice(0, 10);

  filters.page = 1;

  if (type === 'unpaid' || type === 'paid') {
    filters.payment_status = type;
    return void loadList();
  }

  filters.payment_status = '';
  filters.time_field = 'created_at';

  if (type === 'today') {
    const date = formatDate(today);
    filters.date_from = date;
    filters.date_to = date;
  }

  if (type === 'seven_days') {
    const start = new Date(today);
    start.setDate(start.getDate() - 6);
    filters.date_from = formatDate(start);
    filters.date_to = formatDate(today);
  }

  if (type === 'thirty_days') {
    const start = new Date(today);
    start.setDate(start.getDate() - 29);
    filters.date_from = formatDate(start);
    filters.date_to = formatDate(today);
  }

  void loadList();
}

async function handleExport() {
  exporting.value = true;

  try {
    const response = await adminOrderApi.createExportJob(buildListParams());
    ElMessage.success(`导出任务已创建：${response.job_no}`);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '导出任务创建失败。');
  } finally {
    exporting.value = false;
  }
}

function openDetail(orderNo: string) {
  void router.push({ name: 'order-detail', params: { orderNo } });
}

function handleSortChange({
  prop,
  order,
}: {
  column: unknown;
  prop: string;
  order: 'ascending' | 'descending' | null;
}) {
  if (!prop || !order) {
    filters.sort_by = 'created_at';
    filters.sort_order = 'desc';
    void loadList();
    return;
  }

  filters.sort_by = prop as AdminOrderFilterModel['sort_by'];
  filters.sort_order = order === 'ascending' ? 'asc' : 'desc';
  filters.page = 1;
  void loadList();
}

function formatDateTime(value?: string | null): string {
  return value || '-';
}

function orderTypeText(value?: string | null): string {
  return ({
    booking_order: '预约订单',
    room_service: '开台订单',
    renewal_order: '续时订单',
    recharge_order: '充值订单',
    benefit_order: '卡券订单',
    third_party_coupon_order: '第三方验券订单',
  } as Record<string, string>)[value || ''] || value || '-';
}

function exceptionTagType(value?: string | null): '' | 'success' | 'warning' | 'danger' | 'info' {
  if (!value || value === 'normal') return 'success';
  if (value === 'marked') return 'warning';
  return 'danger';
}

onMounted(() => {
  void Promise.all([loadFilterOptions(), loadList()]);
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>订单列表</h2>
          <p>客服、运营和财务统一使用的平台订单查询入口。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadList">
            刷新
          </el-button>
          <el-button type="primary" :icon="Download" :loading="exporting" @click="handleExport">
            导出
          </el-button>
        </div>
      </div>

      <div class="order-summary-grid">
        <article v-for="card in summaryCards" :key="card.label" class="order-summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
          <small>{{ card.hint }}</small>
        </article>
      </div>

      <div class="content-panel">
        <div class="quick-filter-row">
          <el-button @click="applyQuickFilter('today')">今天</el-button>
          <el-button @click="applyQuickFilter('seven_days')">近 7 天</el-button>
          <el-button @click="applyQuickFilter('thirty_days')">近 30 天</el-button>
          <el-button @click="applyQuickFilter('unpaid')">未支付</el-button>
          <el-button @click="applyQuickFilter('paid')">已支付</el-button>
        </div>

        <el-form :inline="true" class="order-filter-form">
          <el-form-item label="订单号">
            <el-input v-model="filters.order_no" placeholder="请输入订单号" clearable />
          </el-form-item>

          <el-form-item label="关键字">
            <el-input v-model="filters.keyword" placeholder="订单号 / 门店 / 房间 / 用户" clearable />
          </el-form-item>

          <el-form-item label="加盟商">
            <el-select
              v-model="filters.franchisee_id"
              placeholder="全部加盟商"
              clearable
              filterable
              :loading="franchiseeLoading"
              style="width: 220px"
            >
              <el-option
                v-for="item in franchisees"
                :key="item.id"
                :label="item.name"
                :value="String(item.id)"
              />
            </el-select>
          </el-form-item>

          <el-form-item label="门店">
            <el-select
              v-model="filters.store_id"
              placeholder="全部门店"
              clearable
              filterable
              :loading="storeLoading"
              style="width: 220px"
            >
              <el-option
                v-for="item in stores"
                :key="item.id"
                :label="item.name"
                :value="String(item.id)"
              />
            </el-select>
          </el-form-item>

          <el-form-item label="订单状态">
            <el-select v-model="filters.order_status" placeholder="全部状态" clearable style="width: 180px">
              <el-option label="待支付" value="PENDING_PAYMENT" />
              <el-option label="已支付" value="PAID" />
              <el-option label="进行中" value="IN_PROGRESS" />
              <el-option label="待完结确认" value="FINISH_CONFIRMED" />
              <el-option label="已完成" value="COMPLETED" />
              <el-option label="已取消" value="CANCELLED" />
              <el-option label="已退款" value="REFUNDED" />
            </el-select>
          </el-form-item>

          <el-form-item label="订单类型">
            <el-select v-model="filters.order_type" placeholder="全部类型" clearable style="width: 180px">
              <el-option label="开台订单" value="room_service" />
              <el-option label="预约订单" value="booking_order" />
              <el-option label="续时订单" value="renewal_order" />
              <el-option label="充值订单" value="recharge_order" />
              <el-option label="卡券订单" value="benefit_order" />
              <el-option label="第三方验券订单" value="third_party_coupon_order" />
            </el-select>
          </el-form-item>

          <el-form-item label="支付状态">
            <el-select v-model="filters.payment_status" placeholder="全部支付状态" clearable style="width: 180px">
              <el-option label="未支付" value="unpaid" />
              <el-option label="处理中" value="pending" />
              <el-option label="已支付" value="paid" />
              <el-option label="支付失败" value="failed" />
            </el-select>
          </el-form-item>

          <el-form-item label="支付方式">
            <el-select v-model="filters.payment_method" placeholder="全部方式" clearable style="width: 180px">
              <el-option label="微信" value="wechat" />
              <el-option label="富友" value="fuyou" />
              <el-option label="汇付" value="huifu" />
              <el-option label="余额" value="balance" />
              <el-option label="现金" value="cash" />
            </el-select>
          </el-form-item>

          <el-form-item label="房间 ID">
            <el-input v-model="filters.room_id" placeholder="房间 ID" clearable />
          </el-form-item>

          <el-form-item label="异常状态">
            <el-select v-model="filters.exception_status" placeholder="全部" clearable style="width: 180px">
              <el-option label="正常" value="normal" />
              <el-option label="人工标记" value="marked" />
              <el-option label="计费异常" value="billing" />
              <el-option label="设备异常" value="device" />
              <el-option label="退款异常" value="refund" />
              <el-option label="任意异常" value="any" />
            </el-select>
          </el-form-item>

          <el-form-item label="时间字段">
            <el-select v-model="filters.time_field" style="width: 160px">
              <el-option label="创建时间" value="created_at" />
              <el-option label="使用开始时间" value="use_start_at" />
            </el-select>
          </el-form-item>

          <el-form-item label="日期范围">
            <div class="date-range-group">
              <el-date-picker
                v-model="filters.date_from"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="开始日期"
                style="width: 160px"
              />
              <span class="date-range-separator">至</span>
              <el-date-picker
                v-model="filters.date_to"
                type="date"
                value-format="YYYY-MM-DD"
                placeholder="结束日期"
                style="width: 160px"
              />
            </div>
          </el-form-item>

          <el-form-item>
            <el-button type="primary" :icon="Search" @click="handleSearch">
              查询
            </el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <el-table :data="items" border stripe v-loading="loading" @sort-change="handleSortChange">
          <el-table-column prop="order_no" label="订单号" min-width="180" />
          <el-table-column prop="user_display_name" label="用户" min-width="140" />
          <el-table-column prop="franchisee_name" label="加盟商" min-width="160" />
          <el-table-column prop="store_name" label="门店" min-width="160" />
          <el-table-column prop="room_name" label="房间" min-width="140" />
          <el-table-column label="类型" min-width="140">
            <template #default="{ row }">
              {{ orderTypeText(row.order_type) }}
            </template>
          </el-table-column>
          <el-table-column prop="order_status_text" label="订单状态" min-width="140">
            <template #default="{ row }">
              <el-tag :type="row.order_status === 'COMPLETED' ? 'success' : row.order_status === 'CANCELLED' ? 'info' : 'warning'">
                {{ row.order_status_text || row.order_status }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="payment_status_text" label="支付状态" min-width="140">
            <template #default="{ row }">
              <el-tag :type="row.payment_status === 'paid' ? 'success' : row.payment_status === 'failed' ? 'danger' : 'warning'">
                {{ row.payment_status_text || row.payment_status || '-' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="order_amount" label="订单金额" min-width="130" sortable="custom" />
          <el-table-column prop="paid_amount" label="实付金额" min-width="130" sortable="custom" />
          <el-table-column prop="channel_text" label="渠道" min-width="140" />
          <el-table-column label="异常" min-width="140">
            <template #default="{ row }">
              <el-tag :type="exceptionTagType(row.exception_status)">
                {{ row.exception_status_text || row.exception_status || 'Normal' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="created_at" label="创建时间" min-width="180" sortable="custom">
            <template #default="{ row }">
              {{ formatDateTime(row.created_at) }}
            </template>
          </el-table-column>
          <el-table-column prop="use_start_at" label="使用开始" min-width="180" sortable="custom">
            <template #default="{ row }">
              {{ formatDateTime(row.use_start_at) }}
            </template>
          </el-table-column>
          <el-table-column prop="use_end_at" label="使用结束" min-width="180">
            <template #default="{ row }">
              {{ formatDateTime(row.use_end_at) }}
            </template>
          </el-table-column>
          <el-table-column label="操作" min-width="120">
            <template #default="{ row }">
              <el-button text type="primary" :icon="View" @click="openDetail(row.order_no)">
                详情
              </el-button>
            </template>
          </el-table-column>
        </el-table>

        <div class="order-pagination">
          <el-pagination
            v-model:current-page="filters.page"
            v-model:page-size="filters.page_size"
            layout="total, sizes, prev, pager, next"
            :page-sizes="[20, 50, 100]"
            :total="total"
            @current-change="loadList"
            @size-change="handleSearch"
          />
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.order-summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.order-summary-card {
  display: flex;
  min-height: 108px;
  flex-direction: column;
  justify-content: space-between;
  gap: 10px;
  padding: 18px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.order-summary-card span,
.order-summary-card small {
  color: #64748b;
}

.order-summary-card strong {
  font-size: 28px;
  color: #0f172a;
}

.quick-filter-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.order-filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
}

.date-range-group {
  display: flex;
  align-items: center;
  gap: 8px;
}

.date-range-separator {
  color: #64748b;
  font-size: 13px;
}

.order-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
