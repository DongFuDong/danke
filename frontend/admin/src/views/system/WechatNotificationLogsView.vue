<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminNotificationApi, { type AdminWechatNotificationLogItem } from '@/api/notifications';
import AdminPageShell from '@/components/common/AdminPageShell.vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';

const loading = ref(false);
const error = ref('');
const items = ref<AdminWechatNotificationLogItem[]>([]);
const summary = ref({
  total: 0,
  sent_total: 0,
  failed_total: 0,
  skipped_total: 0,
  pending_total: 0,
});
const meta = ref({
  page: 1,
  page_size: 20,
  total: 0,
});

const filters = reactive({
  scene_code: '',
  status: '',
  recipient_type: '',
  order_no: '',
  reservation_no: '',
  skip_reason: '',
  store_id: '',
  member_mobile: '',
  date_from: '',
  date_to: '',
});

const sceneOptions = [
  { label: '用户下单通知', value: 'user_order_created' },
  { label: '用户开始当天提醒', value: 'user_booking_start_day' },
  { label: '用户开始前30分钟提醒', value: 'user_booking_near_start' },
  { label: '商户收到下单通知', value: 'merchant_order_created' },
  { label: '商户收到到店通知', value: 'merchant_order_started' },
  { label: '商户收到打扫提醒', value: 'merchant_order_completed' },
];

const statusOptions = [
  { label: '待发送', value: 'pending' },
  { label: '发送成功', value: 'sent' },
  { label: '发送失败', value: 'failed' },
  { label: '已跳过', value: 'skipped' },
];

const recipientTypeOptions = [
  { label: '用户', value: 'user' },
  { label: '商户', value: 'merchant' },
  { label: '系统', value: 'system' },
];

const empty = computed(() => !loading.value && !error.value && items.value.length === 0);

function formatScene(value: string) {
  return sceneOptions.find((item) => item.value === value)?.label ?? value;
}

function formatStatus(value: string) {
  return statusOptions.find((item) => item.value === value)?.label ?? value;
}

function formatRecipientType(value: string) {
  return recipientTypeOptions.find((item) => item.value === value)?.label ?? value;
}

function statusTagType(value: string): 'success' | 'warning' | 'danger' | 'info' {
  if (value === 'sent') return 'success';
  if (value === 'failed') return 'danger';
  if (value === 'skipped') return 'warning';
  return 'info';
}

function formatRecipient(row: AdminWechatNotificationLogItem) {
  if (row.recipient_type === 'user') {
    return row.member_mobile || row.member_nickname || row.recipient_openid || '--';
  }

  if (row.recipient_type === 'merchant') {
    return row.merchant_user_name || row.recipient_openid || '--';
  }

  return row.recipient_openid || '--';
}

function formatJson(value: unknown) {
  if (!value || typeof value !== 'object') {
    return '--';
  }

  return JSON.stringify(value, null, 2);
}

async function loadLogs(page = meta.value.page) {
  loading.value = true;
  error.value = '';

  try {
    const response = await adminNotificationApi.logs({
      ...filters,
      scene_code: filters.scene_code || undefined,
      status: filters.status || undefined,
      recipient_type: filters.recipient_type || undefined,
      order_no: filters.order_no || undefined,
      reservation_no: filters.reservation_no || undefined,
      skip_reason: filters.skip_reason || undefined,
      store_id: filters.store_id || undefined,
      member_mobile: filters.member_mobile || undefined,
      date_from: filters.date_from || undefined,
      date_to: filters.date_to || undefined,
      page,
      page_size: meta.value.page_size,
    });

    items.value = response.items;
    summary.value = {
      total: Number(response.summary?.total || 0),
      sent_total: Number(response.summary?.sent_total || 0),
      failed_total: Number(response.summary?.failed_total || 0),
      skipped_total: Number(response.summary?.skipped_total || 0),
      pending_total: Number(response.summary?.pending_total || 0),
    };
    meta.value = {
      page: Number(response.meta?.page || page),
      page_size: Number(response.meta?.page_size || meta.value.page_size),
      total: Number(response.meta?.total || 0),
    };
  } catch (err) {
    error.value = err instanceof Error ? err.message : '服务号通知日志加载失败';
    ElMessage.error(error.value);
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.scene_code = '';
  filters.status = '';
  filters.recipient_type = '';
  filters.order_no = '';
  filters.reservation_no = '';
  filters.skip_reason = '';
  filters.store_id = '';
  filters.member_mobile = '';
  filters.date_from = '';
  filters.date_to = '';
  meta.value.page = 1;
  void loadLogs(1);
}

function handleRefresh() {
  void loadLogs(meta.value.page);
}

function handlePageChange(page: number) {
  meta.value.page = page;
  void loadLogs(page);
}

onMounted(() => {
  void loadLogs(1);
});
</script>

<template>
  <AdminPageShell
    title="服务号通知日志"
    description="查看服务号订单通知、预约提醒的发送结果、失败原因、跳过原因与微信返回值。"
    :loading="loading"
    :error="error"
    :empty="empty"
    empty-text="暂无服务号通知日志"
    @retry="loadLogs(1)"
  >
    <template #actions>
      <el-button @click="handleRefresh">刷新</el-button>
    </template>

    <div class="content-panel filter-panel">
      <el-form inline class="filter-form">
        <el-form-item label="通知场景">
          <el-select v-model="filters.scene_code" clearable placeholder="全部场景" style="width: 220px">
            <el-option v-for="item in sceneOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="发送状态">
          <el-select v-model="filters.status" clearable placeholder="全部状态" style="width: 140px">
            <el-option v-for="item in statusOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="接收人类型">
          <el-select v-model="filters.recipient_type" clearable placeholder="全部类型" style="width: 140px">
            <el-option
              v-for="item in recipientTypeOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="门店">
          <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
        </el-form-item>
        <el-form-item label="手机号">
          <el-input v-model="filters.member_mobile" clearable placeholder="用户手机号" style="width: 150px" />
        </el-form-item>
        <el-form-item label="订单号">
          <el-input v-model="filters.order_no" clearable placeholder="订单号" style="width: 180px" />
        </el-form-item>
        <el-form-item label="预约号">
          <el-input v-model="filters.reservation_no" clearable placeholder="预约号" style="width: 180px" />
        </el-form-item>
        <el-form-item label="失败/跳过原因">
          <el-input
            v-model="filters.skip_reason"
            clearable
            placeholder="例如 template_id_missing"
            style="width: 220px"
          />
        </el-form-item>
        <el-form-item label="开始日期">
          <el-date-picker v-model="filters.date_from" type="date" value-format="YYYY-MM-DD" placeholder="开始日期" />
        </el-form-item>
        <el-form-item label="结束日期">
          <el-date-picker v-model="filters.date_to" type="date" value-format="YYYY-MM-DD" placeholder="结束日期" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="loadLogs(1)">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div class="summary-grid">
      <article class="summary-card">
        <span>日志总数</span>
        <strong>{{ summary.total }}</strong>
      </article>
      <article class="summary-card">
        <span>发送成功</span>
        <strong>{{ summary.sent_total }}</strong>
      </article>
      <article class="summary-card">
        <span>发送失败</span>
        <strong>{{ summary.failed_total }}</strong>
      </article>
      <article class="summary-card">
        <span>已跳过</span>
        <strong>{{ summary.skipped_total }}</strong>
      </article>
      <article class="summary-card">
        <span>待发送</span>
        <strong>{{ summary.pending_total }}</strong>
      </article>
    </div>

    <div class="content-panel">
      <el-table :data="items" border stripe table-layout="fixed">
        <el-table-column prop="created_at" label="记录时间" min-width="160" />
        <el-table-column label="通知场景" min-width="180">
          <template #default="{ row }">{{ formatScene(row.scene_code) }}</template>
        </el-table-column>
        <el-table-column label="发送状态" min-width="110">
          <template #default="{ row }">
            <el-tag :type="statusTagType(row.status)" effect="light">{{ formatStatus(row.status) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="接收人类型" min-width="110">
          <template #default="{ row }">{{ formatRecipientType(row.recipient_type) }}</template>
        </el-table-column>
        <el-table-column label="接收人" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">{{ formatRecipient(row) }}</template>
        </el-table-column>
        <el-table-column prop="store_name" label="门店" min-width="150" show-overflow-tooltip />
        <el-table-column prop="room_name" label="房间" min-width="140" show-overflow-tooltip />
        <el-table-column prop="order_no" label="订单号" min-width="170" show-overflow-tooltip />
        <el-table-column prop="reservation_no" label="预约号" min-width="170" show-overflow-tooltip />
        <el-table-column prop="template_id" label="模板 ID" min-width="180" show-overflow-tooltip />
        <el-table-column prop="skip_reason" label="失败/跳过原因" min-width="180" show-overflow-tooltip />
        <el-table-column label="微信请求" min-width="260">
          <template #default="{ row }">
            <pre class="json-cell">{{ formatJson(row.request_payload) }}</pre>
          </template>
        </el-table-column>
        <el-table-column label="微信返回" min-width="260">
          <template #default="{ row }">
            <pre class="json-cell">{{ formatJson(row.response_payload) }}</pre>
          </template>
        </el-table-column>
      </el-table>

      <div class="table-footer">
        <el-pagination
          background
          layout="total, prev, pager, next"
          :current-page="meta.page"
          :page-size="meta.page_size"
          :total="meta.total"
          @current-change="handlePageChange"
        />
      </div>
    </div>
  </AdminPageShell>
</template>

<style scoped>
.filter-panel {
  margin-bottom: 16px;
}

.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.summary-card {
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span {
  display: block;
  font-size: 12px;
  color: #64748b;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  font-size: 24px;
  color: #0f172a;
}

.json-cell {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-all;
  font-size: 12px;
  line-height: 1.5;
  color: #475569;
}

.table-footer {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

@media (max-width: 1440px) {
  .summary-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
